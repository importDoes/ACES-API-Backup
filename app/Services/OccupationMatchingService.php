<?php

namespace App\Services;

use App\Models\OnetOccupation;
use App\Models\RouteEvaluation;
use Illuminate\Support\Collection;

class OccupationMatchingService
{
    private const DIMENSIONS = ['R', 'I', 'A', 'S', 'E', 'C'];

    private const ONET_COLUMNS = [
        'R' => 'riasec_r',
        'I' => 'riasec_i',
        'A' => 'riasec_a',
        'S' => 'riasec_s',
        'E' => 'riasec_e',
        'C' => 'riasec_c',
    ];

    /**
     * Match a completed RIASEC evaluation against eligible O*NET occupations.
     *
     * Normalization:
     * - Student raw_score (0..20) -> s_d = raw_score / 20 in [0, 1]
     * - O*NET OI value (1..7)     -> o_d = (riasec_d - 1) / 6 in [0, 1]
     *
     * Similarity:
     * - Cosine similarity between S and O in [0, 1]^6, scaled to 0..100%.
     * - Ties are broken deterministically by onet_soc_code ascending.
     */
    public function match(RouteEvaluation $evaluation, int $limit = 10): Collection
    {
        $evaluation->loadMissing('dimensionScores');

        $studentVector = [];
        $studentNormSq = 0.0;

        foreach (self::DIMENSIONS as $dim) {
            $scoreRow = $evaluation->dimensionScores->firstWhere('dimension_code', $dim);
            $raw = $scoreRow ? (float) $scoreRow->raw_score : 0.0;
            $normalized = max(0.0, min(1.0, $raw / 20.0));
            $studentVector[$dim] = $normalized;
            $studentNormSq += $normalized * $normalized;
        }

        $studentNorm = sqrt($studentNormSq);

        $occupations = OnetOccupation::eligibleForMatching()
            ->with(['tasks' => fn ($q) => $q->orderBy('task_id')->limit(5)])
            ->get();

        $scored = $occupations->map(function (OnetOccupation $occ) use ($studentVector, $studentNorm) {
            $dot = 0.0;
            $occNormSq = 0.0;

            foreach (self::DIMENSIONS as $dim) {
                $col = self::ONET_COLUMNS[$dim];
                $rawOcc = (float) $occ->{$col};
                $o = max(0.0, min(1.0, ($rawOcc - 1.0) / 6.0));
                $dot += $studentVector[$dim] * $o;
                $occNormSq += $o * $o;
            }

            $occNorm = sqrt($occNormSq);
            $similarity = ($studentNorm > 0.0 && $occNorm > 0.0)
                ? round(($dot / ($studentNorm * $occNorm)) * 100.0, 2)
                : 0.0;

            return [
                'onet_soc_code' => $occ->onet_soc_code,
                'title' => $occ->title,
                'description' => $occ->description,
                'similarity_score' => $similarity,
                'first_high_point' => $occ->first_high_point,
                'second_high_point' => $occ->second_high_point,
                'third_high_point' => $occ->third_high_point,
                'tasks' => $occ->tasks->map(fn ($t) => [
                    'task_id' => $t->task_id,
                    'task' => $t->task,
                    'task_type' => $t->task_type,
                ])->values()->all(),
            ];
        });

        return $scored->sort(function (array $a, array $b) {
            $cmp = $b['similarity_score'] <=> $a['similarity_score'];
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp($a['onet_soc_code'], $b['onet_soc_code']);
        })->take($limit)->values();
    }
}
