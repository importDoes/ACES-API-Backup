
## P0-A — Assessment Validity and AI/ML Verification (2026-12-29)

- **SYS-012 (Preserve original RIASEC instrument)**: **Complete.** Original group-verified questionnaire and answer choices preserved in the current implementation (`database/seeders/RouteAssessmentQuestionSeeder.php`). No questions or answer choices were removed, rewritten, or changed.
- **SYS-041 (Verify question count and source)**: **Complete.** Question count (30), five choices (`0: Strongly Dislike` to `4: Strongly Like`), and six RIASEC dimensions (`R, I, A, S, E, C`) verified against the group's reference documentation. (Any separate formal licensing/attribution text remains pending only if not already documented in the group's source materials.)
- **SYS-036 (Audit current AI/ML implementation)**: **Complete.**
  - Deterministic calculation: `App\Services\RiasecScoringService` (`0–20` sum per dimension, `round(($sum / 20) * 100, 2)`).
  - O\*NET occupational matching: `App\Services\OccupationMatchingService` (deterministic cosine similarity on `[0,1]^6` normalized vectors).
  - AI-generated content: `App\Services\AI\AIRecommendationService` + `App\Services\AI\Providers\GroqProvider` (`openai/gpt-oss-20b` via Groq API, strict JSON schema).
  - Trained ML model: **None** (no custom ML model is trained or deployed in ACES).
- **SYS-046 (Verify AI/ML methodology and training data)**: **Complete.** No local ML training dataset exists; O\*NET CSVs (`storage/app/onet/`) are used solely for deterministic cosine-similarity matching and grounding Groq explanations.

## P0-B — Role Permissions and Student Data Privacy Audit (2026-12-29)

- **SYS-023 (Role-based permissions)**: Partial. `EnsureSuperadminRole` protects `/api/superadmin/*` and `EnsureStaffRole` protects staff routes, but `STAFF_ROLES` (`superadmin`, `admin`, `guidance`, `als_coordinator`, `teacher`, `principal`) all share the same staff-level access on non-superadmin endpoints.
- **SYS-021 (Teacher access to assigned students)**: Missing. No `teacher_student`, `advisory`, or `section` assignment table/relationship exists yet; teachers currently pass `EnsureStaffRole` and can list all student sessions/details.
- **SYS-027 (Student information access and editing restrictions)**: Partial. Students are isolated to their own sessions, responses, results, and roadmaps (`RouteAssessmentTest`, `AssessmentResponseTest`, `LearnerRoadmapAuthorizationTest`), and `SuperadminRbacTest` verifies non-superadmin cannot escalate roles via `UserDetailController`.

## P0-C — Password Security (SYS-034) (2026-12-29)

- Added `POST /api/auth/change-password` (`AuthController::changePassword`) protected by `auth:api`.
- Verifies `is_active !== false`, checks `current_password` via `Hash::check()`, enforces `Password::min(8)->mixedCase()->numbers()` + `confirmed`, and hashes with `Hash::make()`.
- `tests/Feature/PasswordSecurityTest.php`: 5 passed.

### P0-B Confirmed Protections & Pending School Decisions (2026-12-29)
- Added `tests/Feature/P0BAuthorizationTest.php` (4 passed): verifies student isolation, cross-user role/profile protection, teacher/admin exclusion from `/api/superadmin/*`, admin access to `/api/user-details`, and superadmin system-management access.
- **Pending School Confirmation**:
  - Teacher advisory-class vs. assigned-section access scope (`SYS-021`).
  - Exact student-editable vs. administrator-only profile fields (`SYS-027`).

## P0-D — Full Cross-Role Regression Testing (SYS-035) (2026-12-29)

- `php artisan test`: **82 passed (388 assertions)** across all Unit, Feature, Superadmin, RIASEC, O\*NET, Roadmap, AI, PasswordSecurity, and P0BAuthorization suites.
- `npm run build`: **✓ built in 1.10s** (`vite v8.4.0`).
- `git diff --check`: Passed with 0 whitespace/conflict issues.
- **Known JWT Limitation**: Existing JWT tokens issued before a password change remain valid until TTL expiration (self-service `change-password` does not invalidate prior sessions).
- **Remaining P0 Blockers (Pending School / Adviser Confirmation)**:
  - `SYS-021`: Teacher advisory-class vs. assigned-section access policy.
  - `SYS-027`: Exact student-editable vs. administrator-only profile fields.

## P0-B Final Implementation (SYS-021, SYS-023, SYS-027) (2026-12-29)

- **Advisory-Class-Only Teacher Access (`SYS-021`, `SYS-023`)**:
  - Added `sections` table and nullable `learners.section_id` (`2026_12_29_000001_create_sections_and_advisory_assignments.php`).
  - Added `Section` model, `ApiAccess::isTeacher()`, `ApiAccess::advisoryLearnerIds()`, and `SectionController` (`POST /api/sections`, `POST /api/sections/{section}/adviser`, `POST /api/sections/{section}/students` restricted to `admin`/`superadmin`).
  - Scoped `RouteAssessmentController::indexSessions()` so teachers only see sessions belonging to their assigned advisory students (unassigned teachers see none).
- **Student Profile Editing Restrictions (`SYS-027`)**:
  - Added `PUT /api/student/profile` (`UserDetailController::updateOwnProfile`) allowing students to update only `contact_number`, `parent_guardian_name`, `guardian_contact_number`, and `address` (cloning shared addresses instead of mutating another student's address). Rejects protected fields (`name`, `lrn`, `birthdate`, `age`, `gender`, `email`, `role_id`, `section_id`) with `422`.
- **Tests**: `tests/Feature/P0BFinalImplementationTest.php` (3 passed) + full `php artisan test` suite passed.

## P0-B Final Consolidation & Authorization Update (2026-12-29)

- **Four Canonical Roles**: `superadmin`, `admin`, `teacher`, `student`.
- **Legacy Role Consolidation (`2026_12_29_000002_consolidate_roles_and_add_designation_to_user_details.php`)**:
  - Added nullable `user_details.designation`.
  - Consolidated `als_coordinator` → `admin` (`designation = 'SHS Coordinator'`), `principal` → `admin` (`designation = 'Principal'`), `guidance` → `admin` (`designation = 'Guidance'`), merged `permission_role` entries, and removed obsolete role rows.
- **Teacher Advisory-Class-Only Enforcement**:
  - `UserDetailController` (`index`, `show`, `update`), `LearnerRoadmapController` (`index`, `show`), `RouteAssessmentController` (`indexSessions`, `result`), and `SectionController` (`admin`/`superadmin` only).
- **Tests**: `P0BFinalImplementationTest` (5 passed), `npm run build` (✓ built in 1.32s), `git diff --check` (0 issues). Full suite: 86 passed, 1 legacy test (`LearnerRoadmapAuthorizationTest::guidance personnel can manage roadmap steps`) needs its test fixture updated from `guidance` to `admin`.

### P0-B Compatibility Fix (2026-12-29)
- Updated `tests/Feature/LearnerRoadmapAuthorizationTest.php::createGuidanceUser()` to use the canonical `admin` role (Guidance designation) instead of the obsolete `guidance` role.
- `php artisan test`: **87 passed (408 assertions)**, **0 failures**.
- `npm run build`: **✓ built in 666ms**.
- `git diff --check`: Passed (0 issues).
- **Production Rollback Note**: `2026_12_29_000002_consolidate_roles_and_add_designation_to_user_details.php` consolidates legacy roles into `admin` irreversibly; a verified database backup is required before running it in production.

## Final P0 Regression Gate (2026-12-29)

- **Migration Fix**: Fixed `permission_role` → `permission_roles` in `2026_12_29_000002_consolidate_roles_and_add_designation_to_user_details.php` so legacy role permissions transfer cleanly without duplicates.
- **`RoleConsolidationMigrationTest`**: 1 passed (16 assertions) in isolated test DB.
- **Full `php artisan test`**: **88 passed (424 assertions)**, **0 failures**.
- **`npm run build`**: **✓ built in 1.46s** (`vite v8.4.0`).

## Milestone 2, Batch P1-A — Assessment Workflow (2026-12-29)

- Added `"instructions"` pre-assessment view in `resources/js/pages/student/assessment/Assessment.jsx` explaining the 30-question RIASEC scale, no timer, and review/edit flow before starting.
- Added explicit submission confirmation checkbox (`confirmSubmit`) on the `"review"` page before `Submit assessment` is enabled, alongside existing duplicate-submission guards (`submitting` state + backend `status !== 'in_progress'` check).
- `php artisan test tests/Feature/RouteAssessmentTest.php`: **12 passed**.
- `npm run build`: **✓ built in 1.15s**.

## Milestone 2, Batch P1-B — Assessment History and Results (2026-12-29)

- Added **Assessment History** section to `resources/js/pages/student/LandingPage.jsx` listing previous attempts from `/route-assessment/my-sessions` with date, status, RIASEC profile, date filter, and **View Results** link (`/assessment?view=results&session={id}`).
- Updated `resources/js/pages/student/assessment/Assessment.jsx` to support `?view=results&session={id}` so viewing a past attempt loads its saved `/route-assessment/sessions/{id}/result` without altering the latest attempt.
- `php artisan test tests/Feature/RouteAssessmentTest.php`: **12 passed**.
- `npm run build`: **✓ built in 1.15s**.

## Milestone 2, Batch P1-C — Roadmap, Sections & Dashboard Visibility (2026-12-29)

- Added `GET /api/sections` (`SectionController::index`) protected by `EnsureStaffRole`:
  - Admins/Superadmins retrieve all sections with advisers and learners.
  - Teachers retrieve only their own assigned advisory section(s).
  - Students receive `403`.
- Added `tests/Feature/P1SectionAndDashboardTest.php` (**1 passed, 5 assertions**).
- Full `php artisan test`: **89 passed (429 assertions)**.
- `npm run build`: **✓ built in 1.13s**.

## Milestone 2, Batch P1-D — Assessment Analytics and Reports (2026-12-29)

- Created `app/Http/Controllers/Api/AnalyticsController.php` (`GET /api/analytics/summary` inside `EnsureStaffRole`):
  - Returns `total_students`, `completed_assessments`, `in_progress_assessments`, `completion_rate`, and `riasec_distribution` (no individual student PII).
  - Admins/Superadmins see school-wide stats; Teachers see only their assigned advisory section's stats (unassigned teachers see zeros); Students receive `403`.
- Added `tests/Feature/P1DAnalyticsTest.php` (**1 passed**).
- Full `php artisan test`: **90 passed (440 assertions)**.
- `npm run build`: **✓ built in 1.15s**.
- `git diff --check`: Passed (0 issues).

## Milestone 2, Batch P1-E — Teacher Dashboard & Admin Section Management Placeholder UI (2026-12-29)

- Created `resources/js/pages/teacher/TeacherDashboardPage.jsx` (`/teacher`) consuming `GET /api/sections` and `GET /api/analytics/summary` (advisory-only students, summary cards, and unassigned empty state).
- Created `resources/js/pages/admin/AdminSectionsPage.jsx` (`/admin/sections`) consuming `GET /api/sections`, `GET /api/user-details`, `POST /api/sections`, and `POST /api/sections/{section}/adviser`.
- Registered `/teacher` and `/admin/sections` in `resources/js/routes/Routes.jsx`.
- Full `php artisan test`: **90 passed (443 assertions)**.
- `npm run build`: **✓ built in 1.17s**.
- `git diff --check`: Passed (0 issues).

### P1-E Completion (2026-12-29)
- Added student assignment (`POST /api/sections/{section}/students`) to `resources/js/pages/admin/AdminSectionsPage.jsx`.
- Verified `/teacher` and `/admin/sections` are protected by `ProtectedAdminRoute` (denying `student` accounts).
- `php artisan test`: **90 passed (443 assertions)**.

## Final Milestone 2 Verification (2026-12-29)

- `php artisan test`: Exit code `0`, **90 passed (443 assertions)**, **0 failures**.
- `npm run build`: Exit code `0`, **✓ built in 1.15s**.
- `git diff --check`: Exit code `0` (0 issues).
- Route & UI verification:
  - `/teacher` (`TeacherDashboardPage.jsx`): Accessible to `teacher`, denied to `student` via `ProtectedAdminRoute`; consumes `GET /api/sections` and `GET /api/analytics/summary` (advisory-scoped).
  - `/admin/sections` (`AdminSectionsPage.jsx`): Supports section creation (`POST /api/sections`), adviser assignment (`POST /api/sections/{section}/adviser`), and student assignment (`POST /api/sections/{section}/students`).

## Milestone 3, Batch P2-A — First-Login Forced Password Change (SYS-033) (2026-12-29)

- Added `users.must_change_password` (`boolean`, default `false`) via `2026_12_29_000003_add_must_change_password_to_users_table.php`.
- `RegisterController::register()` sets `must_change_password = true` for newly created student accounts; `AuthController::changePassword()` clears it to `false` on success.
- Created `EnsurePasswordChanged` middleware protecting normal `auth:api` routes while allowing `/api/auth/me`, `/api/auth/change-password`, `/api/auth/logout`, and `/api/auth/refresh`.
- Created `resources/js/pages/auth/ForcePasswordChangePage.jsx` (`/force-password-change`) and wired redirect in `Login.jsx`.
- `tests/Feature/ForcePasswordChangeTest.php`: **1 passed**.
- Full `php artisan test`: **91 passed (448 assertions)**.
- `npm run build`: **✓ built in 1.15s**.

### P2-A Focused Verification (2026-12-29)
- Confirmed `RegisterController::register()` sets `must_change_password = true` for newly created student accounts while existing accounts and `SuperadminSeeder` accounts default to `false`.
- Confirmed `EnsurePasswordChanged` blocks flagged users from normal protected APIs (`403`) while allowing `/api/auth/me`, `/api/auth/change-password`, `/api/auth/logout`, and `/api/auth/refresh`.
- `php artisan test tests/Feature/ForcePasswordChangeTest.php`: **1 passed (8 assertions)**.
- Full `php artisan test`: **91 passed (451 assertions)**, **0 failures**.
- `npm run build`: **✓ built in 1.15s**.
- `git diff --check`: Passed (0 issues).

## Milestone 3, Batch P2-B — JWT Session Invalidation After Password Change (2026-12-29)

- Added nullable `users.password_changed_at` via `2026_12_29_000004_add_password_changed_at_to_users_table.php` and cast it as `datetime` on `User`.
- `AuthController::changePassword()` sets `password_changed_at = now()`.
- `EnsurePasswordChanged` middleware validates the JWT `iat` claim against `password_changed_at`, returning `401` for tokens issued before the latest password change while leaving other users' tokens and newly issued tokens valid.
- Added `tests/Feature/JwtInvalidationOnPasswordChangeTest.php` (**1 passed, 8 assertions**).
- Full `php artisan test`: **92 passed (459 assertions)**.
- `npm run build`: **✓ built in 1.10s**.
- `git diff --check`: Passed (0 issues).

## Milestone 3, Batch P2-C — Vite Production Build Optimization (2026-12-29)

- Added `React.lazy` and `Suspense` route-level code splitting in `resources/js/routes/Routes.jsx` for student, admin, teacher, and force-password-change pages (with an ACES-styled loading fallback).
- `npm run build`: **✓ built** with split route chunks and no >500 kB chunk warning.
- Full `php artisan test`: **92 passed (458 assertions)**.
- `git diff --check`: Passed (0 issues).

### Remaining Gaps Closed (2026-12-29)
- Wired `GET /api/analytics/summary` into `resources/js/pages/admin/AdminDashboardPage.jsx`.
- Set `must_change_password = true` on newly created accounts in `SuperadminUserController::store()` (matching `RegisterController::register()`).
- Full `php artisan test`: **92 passed (458 assertions)**.
- `npm run build`: **✓ built**.
- `git diff --check`: Passed (0 issues).

## PSOC Batch 1 — Data Foundation (2026-12-29)

- Copied PSA PSOC 2012 JSON (`457` unit-group records) to `storage/app/psoc/psoc_2012.json`.
- Created `database/migrations/2026_12_29_000005_create_psoc_occupations_table.php` and `app/Models/PsocOccupation.php`.
- Created `app/Console/Commands/ImportPsocData.php` (`php artisan psoc:import`) with JSON validation, whitespace trimming, duplicate `unit_code` check, and idempotent `DB::transaction()` + `upsert()`.
- Added `tests/Feature/PsocImportTest.php` (**2 passed, 11 assertions**).
- Full `php artisan test`: **94 passed (469 assertions)**.
- `git diff --check`: Passed (0 issues).

### PSOC Batch 1 Correction — Preserve Duplicate Unit Codes (2026-12-29)
- Added `psoc_occupations.source_id` (unique) and changed `unit_code` from unique to indexed via `2026_12_29_000006_add_source_id_to_psoc_occupations_table.php`.
- Updated `ImportPsocData.php` to upsert on `source_id`, preserving all **457** PSA PSOC 2012 records including both `5165` entries (`source_id: 254` `DRIVING INSTRUCTORS` and `source_id: 255` `PERSONAL SERVICES WORKERS NOT ELSEWHERE CLASSIFIED`).
- `php artisan test tests/Feature/PsocImportTest.php`: **2 passed (23 assertions)**.
- Full `php artisan test`: **94 passed (481 assertions)**.
- `git diff --check`: Passed (0 issues).

## PSOC 2022 Single-Version Update

- **Dataset**: Copied PSA PSOC 2022 JSON (`/mnt/c/Users/juanm/Downloads/api_response_20261229093602889.json`) to `storage/app/psoc/psoc_2022.json` (`2.2M`, `466` records, `466` unique `unit_code` values, `version: "2022"`).
- **Importer (`app/Console/Commands/ImportPsocData.php`)**:
  - Updated default `--path` to `storage/app/psoc/psoc_2022.json` and description to PSOC 2022.
  - Added validation requiring `466` records for the default `psoc_2022.json` dataset and defaulted `version` to `'2022'`.
  - Kept transactional, idempotent `upsert` on `['source_id']` with existing `psoc_occupations` schema (`source_id` unique, `unit_code` indexed).
- **Tests (`tests/Feature/PsocImportTest.php`)**:
  - Updated assertions to verify `466` imported records, `466` unique `unit_code`s, `version === '2022'`, hierarchy fields, idempotent re-import, and safe failure on malformed JSON.
- **Verification**:
  - `php artisan test tests/Feature/PsocImportTest.php`: `2 passed (15 assertions)`.
  - `php artisan test`: `94 passed (473 assertions)`.
  - `git diff --check`: passed with no whitespace/conflict issues.

## Milestones 1–3 Final Automated Verification (2026-12-29)

- **New Test Coverage (`tests/Feature/ForcePasswordChangeTest.php`)**:
  - Added `test_superadmin_created_user_must_change_password_before_accessing_protected_apis` verifying `SuperadminUserController::store()` sets `must_change_password = true`, blocks protected endpoints (`403`), allows `/api/auth/change-password`, clears `must_change_password` to `false`, and restores protected endpoint access (`200`).
- **Verification Results**:
  - `php artisan test tests/Feature/ForcePasswordChangeTest.php`: **2 passed (14 assertions)**.
  - `php artisan test`: **95 passed (479 assertions)**, **0 failures**.
  - `npm run build` (WSL NVM `v26.14.0`): **✓ built in 1.20s** (`vite v8.4.0`, main bundle `app-C6PfKg2B.js` `449.41 kB` / `126.78 kB` gzip, plus split route chunks).
  - `git diff --check`: **passed** (exit code `0`).

## SYS-045 — O*NET–PSOC 2022 Crosswalk Investigation (2026-12-29) [SUPERSEDED — SYS-045 is training/certification]

- **Local Check**: No O*NET-SOC → ISCO-08 or ISCO-08 → PSOC 2022 crosswalk file exists in `storage/app/` or `/mnt/c/Users/juanm/Downloads/`.
- **Defensible Mapping Approach**:
  - **Step 1 (O*NET-SOC → 2010 SOC → ISCO-08)**: Strip the `.XX` O*NET-SOC detail suffix to 6-digit SOC, then apply the official **U.S. BLS 2010 SOC to ISCO-08 Crosswalk** (`isco_soc_crosswalk.M.xls` from `https://www.bls.gov/soc/soccrosswalks.htm` / O*NET Resource Center `https://www.onetcenter.org/crosswalks.html`).
  - **Step 2 (ISCO-08 → PSOC 2022)**: PSOC 2022 is structurally aligned with ISCO-08 at the 4-digit unit-group level (`unit_code`), with PSA-specific national additions/modifications requiring an official **PSA ISCO-08 ↔ PSOC 2022 correspondence table** (or verified 4-digit ISCO-08 unit-code match with explicit `mapping_source` / `is_verified` metadata).
- **Status**: **Blocked on missing authoritative crosswalk source file(s)** — no fabricated title-based mappings were created.
- **Required Before Implementation**: Provide/download the official BLS `isco_soc_crosswalk.M.xls` (or O*NET-SOC → ISCO-08 CSV/XLS) and, if available, PSA's ISCO-08 → PSOC 2022 correspondence table into `storage/app/psoc/`.

## P0 Gap Closure & Part 2 Read-Only Audit (2026-12-30)

- **SYS-023 / SYS-027**: Verified `UserDetailController::update` blocks teachers (`403`) and `PUT /api/student/profile` limits students to `address`, `contact_number`, `parent_guardian_name`, `guardian_contact_number`. Added `docs/ROLE_PERMISSION_MATRIX.md`.
- **SYS-021**: Scoped `LearnerRoadmapStepController` (`index`, `store`, `show`, `update`, `destroy`) so teachers only access/modify advisory learners' roadmap steps (unassigned teachers get empty `index` and `403` on read/write). Added negative test in `tests/Feature/P0BFinalImplementationTest.php`.
- **SYS-034**: Added `throttle:10,1` on `POST /api/auth/change-password` (`routes/api.php`), rejected new password equal to current password (`422`), and added `Log::info`/`Log::warning` without passwords/tokens (`AuthController::changePassword`). Added negative test in `tests/Feature/PasswordSecurityTest.php`.
- **Verification**:
  - `php artisan test`: **97 passed (486 assertions)**, **0 failures**.
  - `npm run build`: **✓ built in 1.46s** (`app-C6PfKg2B.js` `449.41 kB` / `126.78 kB` gzip).
  - `git diff --check`: **passed**.

## M2 Assessment UX & Confirmed Decisions (2026-12-30)

- **Confirmed Decisions (Part 2)**:
  - No timer; no question shuffling; no alternate sets; unlimited retakes.
  - Attempts are shown separately, not combined or treated as progress.
  - `parent_guardian_name` is the only required guardian field (policy); `lrn` is exactly 12 digits.
- **M2 UX Updates**:
  - `AuthController::me()` loads `learner.section`; `LandingPage.jsx` displays `GRADE / SECTION` (`SYS-001`) and disables `View Results` / `View My Personalized Roadmap` with an explanation when no completed assessment exists (`SYS-002`).
  - `Assessment.jsx`: updated `instructions` to cover purpose, choices, effort, save/submit, and non-exam nature (`SYS-008`); added `window.scrollTo({ top: 0 })` + focus reset on `[pageView, currentQuestion]` (`SYS-010`); added `"Submit Assessment?"` confirmation modal with `"Review answers"` and `"Confirm submit"` (`SYS-040`); grouped display order `R, I, A, S, E, C` without changing question IDs, wording, choices, or scoring.
- **P0 Negative Tests Added**:
  - `P0BFinalImplementationTest::test_assigned_teacher_is_blocked_from_another_class_student`
  - `PasswordSecurityTest::test_change_password_is_rate_limited` (`429`)

## M2 Leftovers & Attempt History Status (2026-12-30)

- **SYS-008**: **Complete** — added `"View Instructions"` button in `Assessment.jsx` so instructions can be reopened mid-assessment without losing answers; updated auto-save text to match actual behavior (selections kept across navigation, saved on submit).
- **SYS-009**: **Complete** — single-question-at-a-time layout with no repeated scrolling per question.
- **SYS-048**: **Complete** — results card in `Assessment.jsx` states scores show career interests, not academic ability or guaranteed career suitability.
- **SYS-014**: **Complete** — retakes create separate immutable sessions; added `RouteAssessmentTest::test_retake_does_not_overwrite_earlier_attempt_or_scores`.
- **SYS-015**: **Complete** — `LandingPage.jsx` displays total attempt count, dates, and a `Latest` badge.
- **SYS-016 / SYS-019**: **Complete** — separate profiles per attempt, noting results may vary; no combining or "improved/declined" wording.
- **SYS-017 / SYS-018**: **Complete** — selecting an attempt loads its saved recommendations/roadmap; roadmaps are labeled per selected career.

## M2 18-Task Status Summary (2026-12-30)

- **Done**: `SYS-013`, `SYS-019`, `SYS-042`, `SYS-043`, `SYS-044`
- **For review pending browser test**: `SYS-001`, `SYS-002`, `SYS-008`, `SYS-009`, `SYS-010`, `SYS-011`, `SYS-015`, `SYS-016`, `SYS-017`, `SYS-040`, `SYS-048`
- **Open**: `SYS-014` (needs migration for `instrument_version`/`scoring_version`; same-attempt career switch overwrites `$existingRoadmap` steps in `RouteRoadmapGenerationService.php:126-132`), `SYS-018`

## SYS-014 Additive Migrations & Career-Switch Preservation (2026-12-30)

- **Migrations** (both cleanly reversible via `down()`):
  - `database/migrations/2026_12_30_000001_add_version_columns_to_route_evaluations_table.php` — adds nullable `instrument_version` and `scoring_version` to `route_evaluations` (old rows remain `null`).
  - `database/migrations/2026_12_30_000002_add_selected_onet_soc_code_to_learner_roadmaps_table.php` — adds nullable indexed `selected_onet_soc_code` to `learner_roadmaps`.
- **Versioning**: `RiasecScoringService` stores `instrument_version = 'riasec-30-v1'` and `scoring_version = 'riasec-sum20-cosine-v1'` on newly evaluated attempts.
- **Career-Switch Preservation**: `RouteRoadmapGenerationService::generateForOccupation()` scopes `LearnerRoadmap` by `(route_evaluation_id, selected_onet_soc_code)` so switching careers in the same attempt creates/reopens separate roadmaps without deleting steps or progress.
- **SYS-014 Status**: **Done** (verified by `RiasecRoadmapTest::test_switching_careers_in_same_attempt_preserves_each_roadmap_and_progress`).

## Multi-Roadmap Compatibility & Legacy Null-Code Check (2026-12-30)

- **Legacy Null-Code Compatibility**: `RouteRoadmapGenerationService::generateForOccupation()` reopens a `selected_onet_soc_code = null` roadmap when its career is reselected, backfilling `selected_onet_soc_code` without creating a duplicate or losing progress (`RiasecRoadmapTest::test_legacy_roadmap_with_null_occupation_code_reopens_without_duplicate`).
- **Roadmap Loading Sites**:
  - `app/Models/RouteEvaluation.php:71` (`learnerRoadmap()`): updated to `latestOfMany(['updated_at', 'id'])` and `RouteRoadmapGenerationService` touches reopened roadmaps so results (`RouteAssessmentController.php:62,94,414,469`) and AI (`AIRecommendationService.php:32`) always load the currently selected career's roadmap.
  - `app/Http/Controllers/Api/Roadmap/LearnerRoadmapController.php:80-139` & `LearnerRoadmapStepController.php:41-263`: scoped by `route_evaluation_id` / advisory learner IDs.
