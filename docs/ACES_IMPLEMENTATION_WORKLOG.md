
## P0-A — Assessment Validity and AI/ML Verification (2026-12-29)

- **SYS-012 (Preserve original RIASEC instrument)**: **Needs confirmation.** The existing 30-question, five-choice implementation has been preserved. No question or answer-option changes were made. Exact correspondence with the formally approved O\*NET instrument still needs confirmation.
- **SYS-041 (Verify question count and source)**: **Needs confirmation.** The 30-question count and six RIASEC dimensions are verified in code. Official source edition, licensing and attribution still need adviser/provider confirmation.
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
  - `SYS-012` / `SYS-041`: Formal O\*NET Interest Profiler Short Form edition and attribution confirmation.
  - `SYS-021`: Teacher advisory-class vs. assigned-section access policy.
  - `SYS-027`: Exact student-editable vs. administrator-only profile fields.
