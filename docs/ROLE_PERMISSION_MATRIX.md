# ACES Role Permission Matrix

Canonical system roles: `superadmin`, `admin`, `teacher`, `student`.
*(Admin-level designations: `Principal`, `Guidance`, `SHS Coordinator`.)*

| Capability / Endpoint | Student | Teacher | Admin | Superadmin |
|---|---|---|---|---|
| Own profile (`GET /api/auth/me`, `PUT /api/student/profile` — address, contact, guardian only) | Yes | Own `/me` only | Own `/me` only | Own `/me` only |
| Other student profiles (`GET /api/user-details`, `PUT/PATCH /api/user-details/{id}`) | 403 | Read advisory only; **403 on write** | Yes (non-superadmin) | Yes |
| Sections (`GET /api/sections`, `POST /api/sections*`) | 403 | Read own advisory section(s); **403 on write** | Yes | Yes |
| Assessments & Results (`/api/route-assessment/*`) | Own only | Read advisory only | Yes | Yes |
| Roadmaps & Steps (`/api/learner-roadmaps*`, `/api/learner-roadmap-steps*`) | Own only (progress update) | Advisory only (read/write) | Yes | Yes |
| Analytics (`GET /api/analytics/summary`) | 403 | Advisory-scoped only | School-wide | School-wide |
| Password Change (`POST /api/auth/change-password`) | Own only (rate-limited, current-pw & non-reuse checked) | Own only | Own only | Own only |
| System / RBAC / User CRUD (`/api/superadmin/*`) | 403 | 403 | 403 | Yes |
