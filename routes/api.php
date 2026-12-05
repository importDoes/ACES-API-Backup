<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers as Controllers;


Route::get('/test', function () {
  return response()->json([
    'message' => 'ACES API is working!'
  ]);
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::group([
  'middleware' => 'api',
  'prefix' => 'auth',
], function () {

  // Public authentication route
  Route::post('login', [Controllers\AuthController::class, 'login']);

  // Protected authentication routes
  Route::middleware('auth:api')->group(function () {
    Route::post('logout', [Controllers\AuthController::class, 'logout']);
    Route::post('refresh', [Controllers\AuthController::class, 'refresh']);
    Route::get('me', [Controllers\AuthController::class, 'me']);
  });
});

Route::middleware('auth:api')->post('register', [
  Controllers\RegisterController::class,
  'register'
]);

/*
|--------------------------------------------------------------------------
| Public API Resources
|--------------------------------------------------------------------------
*/

// Route::apiResources([
//   'users' => Controllers\UserController::class,
//   'permissions' => Controllers\PermissionController::class,
//   'roles' => Controllers\RoleController::class,
//   'addresses' => Controllers\AddressController::class,
//   'user-details' => Controllers\UserDetailController::class,
// ]);

Route::middleware(['auth:api', \App\Http\Middleware\EnsureStaffRole::class])->group(function () {
  Route::apiResources([
    'users' => Controllers\UserController::class,
    'permissions' => Controllers\PermissionController::class,
    'roles' => Controllers\RoleController::class,
    'guidance-personnel' => Controllers\Api\User\GuidancePersonnelController::class,
    'guidance-reviews' => Controllers\Api\Guidance\GuidanceReviewController::class,
  ]);
});

Route::middleware('auth:api')->group(function () {
  Route::apiResources([
    'addresses' => Controllers\AddressController::class,
    'user-details' => Controllers\UserDetailController::class,
    'learners' => Controllers\LearnerController::class,
    'academic-records' => Controllers\Api\User\AcademicRecordController::class,

    'evaluations' => Controllers\Api\Evaluation\EvaluationController::class,
    'evaluation-scores' => Controllers\Api\Evaluation\EvaluationScoreController::class,
    'recommendations' => Controllers\Api\Evaluation\RecommendationController::class,

    'learner-roadmaps' => Controllers\Api\Roadmap\LearnerRoadmapController::class,
    'learner-roadmap-steps' => Controllers\Api\Roadmap\LearnerRoadmapStepController::class,
    'learner-reports' => Controllers\Api\Roadmap\LearnerReportController::class,
  ]);

  $referenceResources = [
    'assessment-dimensions' => Controllers\Api\Assessment\AssessmentDimensionController::class,
    'assessment-indicators' => Controllers\Api\Assessment\IndicatorController::class,
    'assessment-questions' => Controllers\Api\Assessment\AssessmentQuestionController::class,
    'assessment-options' => Controllers\Api\Assessment\AssessmentOptionController::class,
    'riasec-types' => Controllers\Api\Scoring\RiasecTypeController::class,
    'indicator-riasec-mappings' => Controllers\Api\Scoring\IndicatorRiasecMappingController::class,
    'option-indicator-scores' => Controllers\Api\Scoring\OptionRiasecMappingController::class,
    'career-pathways' => Controllers\Api\Career\CareerPathwayController::class,
    'pathway-criteria' => Controllers\Api\Career\PathwayCriteriaController::class,
    'occupational-fields' => Controllers\Api\Career\OccupationalFieldController::class,
    'occupations' => Controllers\Api\Career\OccupationController::class,
    'roadmap-templates' => Controllers\Api\Roadmap\RoadmapTemplateController::class,
    'roadmap-steps' => Controllers\Api\Roadmap\RoadmapStepController::class,
  ];

  Route::apiResources($referenceResources, ['only' => ['index', 'show']]);
  Route::middleware(\App\Http\Middleware\EnsureStaffRole::class)->group(function () use ($referenceResources) {
    Route::apiResources($referenceResources, ['only' => ['store', 'update', 'destroy']]);
  });
});

/*
|--------------------------------------------------------------------------
| Protected Assessment Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->group(function () {

    Route::post(
        'assessment-sessions/{assessmentSession}/submit',
        [
            Controllers\Api\Assessment\AssessmentSessionController::class,
            'submit'
        ]
    );

    Route::apiResources([
        'assessment-sessions' => Controllers\Api\Assessment\AssessmentSessionController::class,
        'assessment-responses' => Controllers\Api\Assessment\AssessmentResponseController::class,
    ]);

});

/*
|--------------------------------------------------------------------------
| New Route Assessment API (SkillUp / CareerPath)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->prefix('route-assessment')->group(function () {

    Route::get(
        '/my-sessions',
        [Controllers\Api\Assessment\RouteAssessmentController::class, 'mySessions']
    );

    Route::middleware(\App\Http\Middleware\EnsureStaffRole::class)->get(
        '/sessions',
        [Controllers\Api\Assessment\RouteAssessmentController::class, 'indexSessions']
    );

    Route::get(
        '/questions',
        [Controllers\Api\Assessment\RouteAssessmentController::class, 'questions']
    );

    Route::post(
        '/sessions',
        [Controllers\Api\Assessment\RouteAssessmentController::class, 'start']
    );

    Route::post(
        '/sessions/{session}/responses',
        [Controllers\Api\Assessment\RouteAssessmentController::class, 'saveResponses']
    );

    Route::post(
        '/sessions/{session}/evaluate',
        [Controllers\Api\Assessment\RouteAssessmentController::class, 'evaluate']
    );

    Route::get(
        '/sessions/{session}/result',
        [Controllers\Api\Assessment\RouteAssessmentController::class, 'result']
    );

});