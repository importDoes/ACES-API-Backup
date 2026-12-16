<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\LearnerRoadmap;
use App\Models\OnetOccupation;
use App\Models\OnetOccupationJobTitle;
use App\Models\OnetOccupationTask;
use App\Models\RouteEvaluation;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OnetOccupationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = OnetOccupation::withCount(['tasks', 'jobTitles']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('onet_soc_code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        if ($request->has('eligible') && $request->query('eligible') !== '') {
            $query->where('is_riasec_eligible', filter_var($request->query('eligible'), FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json([
            'status' => 'success',
            'message' => 'O*NET occupations retrieved successfully.',
            'data' => $query->orderBy('onet_soc_code')->paginate($perPage),
        ]);
    }

    public function show(OnetOccupation $onetOccupation): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'O*NET occupation retrieved successfully.',
            'data' => $onetOccupation->load(['tasks', 'jobTitles']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'onet_soc_code' => ['required', 'string', 'max:20', Rule::unique('onet_occupations', 'onet_soc_code')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'riasec_r' => ['nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_i' => ['nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_a' => ['nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_s' => ['nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_e' => ['nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_c' => ['nullable', 'numeric', 'min:0', 'max:7'],
            'first_high_point' => ['nullable', 'integer', 'min:1', 'max:6'],
            'second_high_point' => ['nullable', 'integer', 'min:1', 'max:6'],
            'third_high_point' => ['nullable', 'integer', 'min:1', 'max:6'],
            'is_riasec_eligible' => ['sometimes', 'boolean'],
        ]);

        $occupation = OnetOccupation::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'O*NET occupation created successfully.',
            'data' => $occupation->loadCount(['tasks', 'jobTitles']),
        ], 201);
    }

    public function update(Request $request, OnetOccupation $onetOccupation): JsonResponse
    {
        $validated = $request->validate([
            'onet_soc_code' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('onet_occupations', 'onet_soc_code')->ignore($onetOccupation->id),
            ],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'riasec_r' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_i' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_a' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_s' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_e' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:7'],
            'riasec_c' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:7'],
            'first_high_point' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:6'],
            'second_high_point' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:6'],
            'third_high_point' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:6'],
            'is_riasec_eligible' => ['sometimes', 'boolean'],
        ]);

        $onetOccupation->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'O*NET occupation updated successfully.',
            'data' => $onetOccupation->fresh()->loadCount(['tasks', 'jobTitles']),
        ]);
    }

    public function destroy(OnetOccupation $onetOccupation): JsonResponse
    {
        $isReferenced = RouteEvaluation::where('selected_onet_soc_code', $onetOccupation->onet_soc_code)->exists()
            || LearnerRoadmap::where('selected_onet_soc_code', $onetOccupation->onet_soc_code)->exists();

        if ($isReferenced) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this O*NET occupation because it is referenced by learner evaluations or roadmaps.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($onetOccupation) {
                $onetOccupation->tasks()->delete();
                $onetOccupation->jobTitles()->delete();
                $onetOccupation->delete();
            });
        } catch (QueryException) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this O*NET occupation because it is referenced by existing records.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'O*NET occupation deleted successfully.',
        ]);
    }

    public function storeTask(Request $request, OnetOccupation $onetOccupation): JsonResponse
    {
        $validated = $request->validate([
            'task_id' => ['nullable', 'string', 'max:50'],
            'task' => ['required', 'string'],
            'task_type' => ['nullable', 'string', 'max:50'],
        ]);

        if (empty($validated['task_id'])) {
            $validated['task_id'] = (string) ((int) OnetOccupationTask::max('id') + 100001);
        }

        $task = $onetOccupation->tasks()->create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Occupation task added successfully.',
            'data' => $task,
        ], 201);
    }

    public function destroyTask(OnetOccupationTask $task): JsonResponse
    {
        $task->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Occupation task deleted successfully.',
        ]);
    }

    public function storeJobTitle(Request $request, OnetOccupation $onetOccupation): JsonResponse
    {
        $validated = $request->validate([
            'job_title' => ['required', 'string', 'max:255'],
            'short_title' => ['nullable', 'string', 'max:255'],
        ]);

        $title = $onetOccupation->jobTitles()->create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Job title added successfully.',
            'data' => $title,
        ], 201);
    }

    public function destroyJobTitle(OnetOccupationJobTitle $jobTitle): JsonResponse
    {
        $jobTitle->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Job title deleted successfully.',
        ]);
    }
}
