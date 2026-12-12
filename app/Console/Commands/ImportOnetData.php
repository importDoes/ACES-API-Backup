<?php

namespace App\Console\Commands;

use App\Models\OnetOccupation;
use App\Models\OnetOccupationJobTitle;
use App\Models\OnetOccupationTask;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportOnetData extends Command
{
    protected $signature = 'onet:import {--path=/mnt/c/Users/juanm/Downloads/ACES-ONET-DATA : Directory containing O*NET CSV files}';

    protected $description = 'Import O*NET occupation data, RIASEC interests, tasks, and job titles';

    private const OI_ELEMENT_MAP = [
        'Realistic' => 'riasec_r',
        'Investigative' => 'riasec_i',
        'Artistic' => 'riasec_a',
        'Social' => 'riasec_s',
        'Enterprising' => 'riasec_e',
        'Conventional' => 'riasec_c',
    ];

    private const IH_ELEMENT_MAP = [
        'First Interest High-Point' => 'first_high_point',
        'Second Interest High-Point' => 'second_high_point',
        'Third Interest High-Point' => 'third_high_point',
    ];

    public function handle(): int
    {
        $basePath = rtrim((string) $this->option('path'), '/');

        $requiredFiles = [
            'occupation_data.csv',
            'career_interest_types.csv',
            'task_statements.csv',
            'job_titles.csv',
        ];

        foreach ($requiredFiles as $file) {
            if (!is_file("{$basePath}/{$file}")) {
                $this->error("Missing required file: {$basePath}/{$file}");
                return self::FAILURE;
            }
        }

        $this->info('Reading O*NET CSV datasets...');

        $interestsByCode = $this->parseInterests("{$basePath}/career_interest_types.csv");

        DB::transaction(function () use ($basePath, $interestsByCode) {
            $now = now();
            $occupationRows = [];

            foreach ($this->readCsv("{$basePath}/occupation_data.csv") as $row) {
                $code = trim((string) ($row['O*NET-SOC Code'] ?? ''));
                if ($code === '') {
                    continue;
                }

                $interest = $interestsByCode[$code] ?? [];

                $hasAllSixOi = isset(
                    $interest['riasec_r'],
                    $interest['riasec_i'],
                    $interest['riasec_a'],
                    $interest['riasec_s'],
                    $interest['riasec_e'],
                    $interest['riasec_c']
                );

                $occupationRows[$code] = [
                    'onet_soc_code' => $code,
                    'title' => trim((string) ($row['Title'] ?? '')),
                    'description' => trim((string) ($row['Description'] ?? '')) ?: null,
                    'riasec_r' => $interest['riasec_r'] ?? null,
                    'riasec_i' => $interest['riasec_i'] ?? null,
                    'riasec_a' => $interest['riasec_a'] ?? null,
                    'riasec_s' => $interest['riasec_s'] ?? null,
                    'riasec_e' => $interest['riasec_e'] ?? null,
                    'riasec_c' => $interest['riasec_c'] ?? null,
                    'first_high_point' => $interest['first_high_point'] ?? null,
                    'second_high_point' => $interest['second_high_point'] ?? null,
                    'third_high_point' => $interest['third_high_point'] ?? null,
                    'is_riasec_eligible' => $hasAllSixOi,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk(array_values($occupationRows), 500) as $chunk) {
                OnetOccupation::upsert(
                    $chunk,
                    ['onet_soc_code'],
                    [
                        'title',
                        'description',
                        'riasec_r',
                        'riasec_i',
                        'riasec_a',
                        'riasec_s',
                        'riasec_e',
                        'riasec_c',
                        'first_high_point',
                        'second_high_point',
                        'third_high_point',
                        'is_riasec_eligible',
                        'updated_at',
                    ]
                );
            }

            $codeToId = OnetOccupation::pluck('id', 'onet_soc_code')->all();

            // Import task statements
            $taskRows = [];
            foreach ($this->readCsv("{$basePath}/task_statements.csv") as $row) {
                $code = trim((string) ($row['O*NET-SOC Code'] ?? ''));
                $occId = $codeToId[$code] ?? null;
                $taskId = (int) ($row['Task ID'] ?? 0);
                $taskText = trim((string) ($row['Task'] ?? ''));

                if (!$occId || $taskId <= 0 || $taskText === '') {
                    continue;
                }

                $taskRows[] = [
                    'onet_occupation_id' => $occId,
                    'task_id' => $taskId,
                    'task' => $taskText,
                    'task_type' => trim((string) ($row['Task Type'] ?? '')) ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($taskRows, 1000) as $chunk) {
                OnetOccupationTask::upsert(
                    $chunk,
                    ['onet_occupation_id', 'task_id'],
                    ['task', 'task_type', 'updated_at']
                );
            }

            // Replace job titles cleanly so re-runs do not duplicate
            DB::table('onet_occupation_job_titles')->delete();
            $jobTitleRows = [];
            foreach ($this->readCsv("{$basePath}/job_titles.csv") as $row) {
                $code = trim((string) ($row['O*NET-SOC Code'] ?? ''));
                $occId = $codeToId[$code] ?? null;
                $jobTitle = trim((string) ($row['Job Title'] ?? ''));

                if (!$occId || $jobTitle === '') {
                    continue;
                }

                $shortTitle = trim((string) ($row['Short Title'] ?? ''));
                $jobTitleRows[] = [
                    'onet_occupation_id' => $occId,
                    'job_title' => $jobTitle,
                    'short_title' => $shortTitle !== '' ? $shortTitle : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($jobTitleRows, 1000) as $chunk) {
                OnetOccupationJobTitle::insert($chunk);
            }
        });

        $total = OnetOccupation::count();
        $eligible = OnetOccupation::eligibleForMatching()->count();
        $excluded = $total - $eligible;
        $tasks = OnetOccupationTask::count();
        $titles = OnetOccupationJobTitle::count();

        $this->info("O*NET import complete:");
        $this->line("  Total occupations: {$total}");
        $this->line("  Eligible for RIASEC matching: {$eligible}");
        $this->line("  Excluded (incomplete RIASEC): {$excluded}");
        $this->line("  Total tasks: {$tasks}");
        $this->line("  Total alternative job titles: {$titles}");

        return self::SUCCESS;
    }

    private function parseInterests(string $filePath): array
    {
        $result = [];

        foreach ($this->readCsv($filePath) as $row) {
            $code = trim((string) ($row['O*NET-SOC Code'] ?? ''));
            $scaleId = trim((string) ($row['Scale ID'] ?? ''));
            $elementName = trim((string) ($row['Element Name'] ?? ''));
            $rawVal = trim((string) ($row['Data Value'] ?? ''));

            if ($code === '' || $rawVal === '' || !is_numeric($rawVal)) {
                continue;
            }

            if ($scaleId === 'OI' && isset(self::OI_ELEMENT_MAP[$elementName])) {
                $col = self::OI_ELEMENT_MAP[$elementName];
                $result[$code][$col] = round((float) $rawVal, 2);
            } elseif ($scaleId === 'IH' && isset(self::IH_ELEMENT_MAP[$elementName])) {
                $col = self::IH_ELEMENT_MAP[$elementName];
                $result[$code][$col] = (int) round((float) $rawVal);
            }
        }

        return $result;
    }

    private function readCsv(string $filePath): \Generator
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Unable to open CSV file: {$filePath}");
        }

        try {
            $headers = fgetcsv($handle);
            if ($headers === false) {
                return;
            }

            // Strip UTF-8 BOM if present on first header
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);

            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) !== count($headers)) {
                    continue;
                }
                yield array_combine($headers, $data);
            }
        } finally {
            fclose($handle);
        }
    }
}
