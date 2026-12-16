<?php

use App\Http\Controllers;
use App\Http\Middleware\EnsureStaffRole;
use App\Http\Middleware\EnsureSuperadminRole;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Test Route
|--------------------------------------------------------------------------
*/

Route::get('/test', function () {
    return response()->json([
        'message' => 'ACES API is working!',
    ]);
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {

    // Public authentication
    Route::post('login', [
        Controllers\AuthController::class,
        'login',
    ]);

    // Protected authentication
    Route::middleware('auth:api')->group(function () {

        Route::post('logout', [
            Controllers\AuthController::class,
            'logout',
        ]);

        Route::post('refresh', [
            Controllers\AuthController::class,
            'refresh',
        ]);

        Route::get('me', [
            Controllers\AuthController::class,
            'me',
        ]);
    });
});

/*
|--------------------------------------------------------------------------
| Registration Routes
|--------------------------------------------------------------------------
*/

// Public registration
Route::post('register', [
    Controllers\RegisterController::class,
    'register',
]);

/*
|--------------------------------------------------------------------------
| Reference and Configuration Resources
|--------------------------------------------------------------------------
*/

$referenceResources = [

    // Assessment Configuration
    'assessment-dimensions' => Controllers\Api\Assessment\AssessmentDimensionController::class,
    'assessment-indicators' => Controllers\Api\Assessment\IndicatorController::class,
    'assessment-questions' => Controllers\Api\Assessment\AssessmentQuestionController::class,
    'assessment-options' => Controllers\Api\Assessment\AssessmentOptionController::class,

    // RIASEC and Scoring Configuration
    'riasec-types' => Controllers\Api\Scoring\RiasecTypeController::class,
    'indicator-riasec-mappings' => Controllers\Api\Scoring\IndicatorRiasecMappingController::class,
    'option-indicator-scores' => Controllers\Api\Scoring\OptionRiasecMappingController::class,

    // Career Configuration
    'career-pathways' => Controllers\Api\Career\CareerPathwayController::class,
    'pathway-criteria' => Controllers\Api\Career\PathwayCriteriaController::class,
    'occupational-fields' => Controllers\Api\Career\OccupationalFieldController::class,
    'occupations' => Controllers\Api\Career\OccupationController::class,

    // Roadmap Templates
    'roadmap-templates' => Controllers\Api\Roadmap\RoadmapTemplateController::class,
    'roadmap-steps' => Controllers\Api\Roadmap\RoadmapStepController::class,
];

/*
|--------------------------------------------------------------------------
| Reference Resource Access
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->group(function () use ($referenceResources) {

    // Authenticated users can view reference data
    Route::apiResources($referenceResources, [
        'only' => ['index', 'show'],
    ]);

    // Only staff can manage reference data
    Route::middleware(EnsureStaffRole::class)->group(function () use ($referenceResources) {

        Route::apiResources($referenceResources, [
            'only' => ['store', 'update', 'destroy'],
        ]);

    });

});

/*
|--------------------------------------------------------------------------
| User and Learner Resources
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->group(function () {

    Route::apiResources([
        'addresses' => Controllers\AddressController::class,
        'user-details' => Controllers\UserDetailController::class,
        'learners' => Controllers\LearnerController::class,
        'academic-records' => Controllers\Api\User\AcademicRecordController::class,
    ]);

});

/*
|--------------------------------------------------------------------------
| Evaluation and Recommendation Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->group(function () {

    Route::apiResource(
        'evaluations',
        Controllers\Api\Evaluation\EvaluationController::class
    )->only(['index', 'show']);

    Route::apiResource(
        'evaluation-scores',
        Controllers\Api\Evaluation\EvaluationScoreController::class
    )->only(['index', 'show']);

    Route::apiResource(
        'recommendations',
        Controllers\Api\Evaluation\RecommendationController::class
    )->only(['index', 'show']);

});

/*
|--------------------------------------------------------------------------
| Learner Roadmap and Report Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->group(function () {

    // Learner roadmaps: viewing only
    Route::apiResource(
        'learner-roadmaps',
        Controllers\Api\Roadmap\LearnerRoadmapController::class
    )->only(['index', 'show']);

    // Learner roadmap steps
    Route::apiResource(
        'learner-roadmap-steps',
        Controllers\Api\Roadmap\LearnerRoadmapStepController::class
    );

    // Learner reports
    Route::apiResource(
        'learner-reports',
        Controllers\Api\Roadmap\LearnerReportController::class
    )->only(['index', 'store', 'show', 'destroy']);

});

/*
|--------------------------------------------------------------------------
| Protected Assessment Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->group(function () {

    // Route::apiResources([

    //     'assessment-sessions' => Controllers\Api\Assessment\AssessmentSessionController::class,
    //     'assessment-responses' => Controllers\Api\Assessment\AssessmentResponseController::class,

    // ]);

    Route::apiResource(
        'assessment-sessions',
        Controllers\Api\Assessment\AssessmentSessionController::class
    )->only(['index', 'store', 'show']);

    Route::apiResource(
        'assessment-responses',
        Controllers\Api\Assessment\AssessmentResponseController::class
    )->only(['index', 'store', 'show', 'update', 'destroy']);

    Route::post(
        'assessment-sessions/{assessmentSession}/submit',
        [
            Controllers\Api\Assessment\AssessmentSessionController::class,
            'submit',
        ]
    );

});

/*
|--------------------------------------------------------------------------
| Route Assessment API (SkillUp / CareerPath)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')
    ->prefix('route-assessment')
    ->group(function () {

        // Retrieve active assessment questions.
        Route::get('/questions', [
            Controllers\Api\Assessment\RouteAssessmentController::class,
            'questions',
        ]);

        // Retrieve the authenticated learner's assessment history.
        Route::get('/my-sessions', [
            Controllers\Api\Assessment\RouteAssessmentController::class,
            'mySessions',
        ]);

        // Only authorized staff can view all learner sessions.
        Route::middleware(EnsureStaffRole::class)->get('/sessions', [
            Controllers\Api\Assessment\RouteAssessmentController::class,
            'indexSessions',
        ]);

        // Start a route assessment session.
        Route::post('/sessions', [
            Controllers\Api\Assessment\RouteAssessmentController::class,
            'start',
        ]);

        // Save learner responses.
        Route::post('/sessions/{session}/responses', [
            Controllers\Api\Assessment\RouteAssessmentController::class,
            'saveResponses',
        ]);

        // Evaluate learner responses.
        Route::post('/sessions/{session}/evaluate', [
            Controllers\Api\Assessment\RouteAssessmentController::class,
            'evaluate',
        ]);

        // Retrieve assessment results.
        Route::get('/sessions/{session}/result', [
            Controllers\Api\Assessment\RouteAssessmentController::class,
            'result',
        ]);

        // Select a matched RIASEC occupation and generate its roadmap.
        Route::post('/sessions/{session}/select-occupation', [
            Controllers\Api\Assessment\RouteAssessmentController::class,
            'selectOccupation',
        ]);
    });

/*
|--------------------------------------------------------------------------
| Superadmin API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:api', EnsureSuperadminRole::class])
    ->prefix('superadmin')
    ->group(function () {
        Route::get('/overview', [
            Controllers\Api\Superadmin\SuperadminDashboardController::class,
            'overview',
        ]);

        Route::get('/system-health', [
            Controllers\Api\Superadmin\SuperadminDashboardController::class,
            'systemHealth',
        ]);

        Route::get('/users', [
            Controllers\Api\Superadmin\SuperadminUserController::class,
            'index',
        ]);
        Route::post('/users', [
            Controllers\Api\Superadmin\SuperadminUserController::class,
            'store',
        ]);
        Route::get('/users/{user}', [
            Controllers\Api\Superadmin\SuperadminUserController::class,
            'show',
        ]);
        Route::match(['put', 'patch'], '/users/{user}', [
            Controllers\Api\Superadmin\SuperadminUserController::class,
            'update',
        ]);
        Route::patch('/users/{user}/status', [
            Controllers\Api\Superadmin\SuperadminUserController::class,
            'toggleStatus',
        ]);
        Route::patch('/users/{user}/role', [
            Controllers\Api\Superadmin\SuperadminUserController::class,
            'assignRole',
        ]);

        Route::apiResource('roles', Controllers\RoleController::class);
        Route::apiResource('permissions', Controllers\PermissionController::class);

        Route::get('/permission-roles', [
            Controllers\PermissionRoleController::class,
            'index',
        ]);
        Route::put('/roles/{role}/permissions', [
            Controllers\PermissionRoleController::class,
            'sync',
        ]);
    });
