# InoSakti Admin UX Redesign Phase 2 Final Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Complete the branded, intuitive, responsive InoSakti experience for authentication, role-specific portal, course/LMS administration, media, assessments, publication, and learner course surfaces without changing existing business rules or data compatibility.

**Architecture:** Extend the Phase 1 server-rendered PHP UI system with focused account, portal, LMS, and learner helpers. Keep authentication, authorization, OTP, course mutations, media mutations, grading, and progress server-side; use vanilla JavaScript only for progressive interaction, focus management, preview, and dirty-state feedback. Work in independently verifiable slices so every intermediate deployment remains runnable.

**Tech Stack:** PHP 8.3, mysqli, MariaDB 11.4, vanilla JavaScript, Tailwind CSS 3.4, Docker Compose, Playwright Chromium.

## Global Constraints

- Preserve existing IDs, slugs, accounts, roles, OTP rules, course content, progress, attempts, certificates, media paths, commerce data, and authorization semantics.
- Use the Phase 1 InoSakti palette: navy `#06133F`, electric blue `#0868E8`, cyan `#18C4F5`, cool neutrals, and red-orange only for danger/blocking states.
- Keep PHP/mysqli; do not introduce a SPA, new backend, new storage provider, or client-authoritative business state.
- Maintain CSRF and role/entity authorization on every mutation.
- Minimum practical target is 44 × 44 px; no document-level horizontal overflow at 390, 768, or 1440 px.
- Use Indonesian interface copy and accessible names; status never relies on color alone.
- Use Playwright fallback because the native Browser plugin is unavailable.
- Preserve unrelated dirty-worktree changes and remove every QA record, file, and session.

---

### Task 1: Phase 2 shared account and LMS UI primitives

**Files:**
- Create: `inc/account_ui.php`
- Create: `admin/inc/courses/ui.php`
- Modify: `admin/inc/ui.php`
- Modify: `resources/css/tailwind.css`
- Test: `tests/account_ui_domain_test.php`
- Test: `tests/course_ui_domain_test.php`

**Interfaces:**
- Produces: `account_ui_mask_email(string): string`, `account_ui_flow_state(array): array`, `courses_ui_step(string,int): array`, `courses_ui_completeness(array): array`, and render-only course/account helpers.
- Consumes: `admin_e`, `admin_url`, Phase 1 UI classes, course aggregate values only.

- [ ] Write failing tests asserting safe email masking, allowed auth flow states, five editor steps, completeness counts, escaped copy, and accessible labels.
- [ ] Run `docker exec -w /var/www/html inosakti-cloud-web php tests/account_ui_domain_test.php` and `course_ui_domain_test.php`; expect missing helper failures.
- [ ] Implement pure normalization/calculation helpers and render-only components with no database access.
- [ ] Add `.account-card`, `.account-field`, `.course-step`, `.entity-card`, `.media-tile`, `.save-state`, and responsive editor utilities using existing brand tokens.
- [ ] Build with `node node_modules/tailwindcss/lib/cli.js -i resources/css/tailwind.css -o assets/css/tailwind.css --minify`.
- [ ] Run both tests and PHP lint; expect PASS/no syntax errors.

### Task 2: Login, registration, OTP, and recovery UX

**Files:**
- Modify: `login.php`
- Modify: `admin/login.php`
- Modify: `admin/inc/bootstrap/mail_otp.php`
- Test: `tests/auth_flow_ui_test.php`
- Test: `tests/otp_security_regression_test.php`

**Interfaces:**
- Consumes: `account_ui_flow_state`, existing `admin_attempt_login`, `admin_create_otp_request`, `admin_verify_otp_request`, `admin_register_student_with_password_hash`, and `admin_login_by_email`.
- Produces: stable `flow=login|register|register_otp|forgot|forgot_otp|success` rendering and non-secret OTP metadata for UI.

- [ ] Write failing tests proving invalid flow normalization, password/OTP values never render, neutral account-discovery copy, masked destination, expiry/retry messages, and admin login redirect compatibility.
- [ ] Run tests inside the web container; expect assertion failures against current tab-only markup.
- [ ] Refactor `login.php` presentation into a staged branded account shell while leaving existing POST action functions authoritative.
- [ ] Add explicit labels, password visibility buttons, six-cell-compatible OTP input behavior with one server field, submitting state, error summary focus, resend cooldown, and safe recovery links.
- [ ] Keep `admin/login.php` as the compatibility redirect to unified login with a safe admin destination hint.
- [ ] Ensure OTP helper returns only request ID, expiry/cooldown metadata, and a development-only OTP under the existing localhost guard.
- [ ] Run auth/OTP tests, existing admin DB failure test, lint, and browser login/register/forgot keyboard QA at 390/768/1440.

### Task 3: Role-aware portal dashboard

**Files:**
- Create: `inc/portal_dashboard.php`
- Modify: `portal.php`
- Test: `tests/portal_dashboard_domain_test.php`

**Interfaces:**
- Produces: `portal_dashboard_actions(array): array`, `portal_course_progress(array): array`, and safe query functions that return empty arrays when optional LMS tables are absent.
- Consumes: current session roles, course enrollment/progress/certificate tables discovered through schema guards.

- [ ] Write failing tests for student, instructor, employee, admin, multi-role action visibility, progress clamping, and optional-table fallback.
- [ ] Implement pure role/action and progress helpers, plus prepared read queries behind table/column guards.
- [ ] Redesign `portal.php` with identity, next action, active courses, completion/certificates, honest recent activity, profile/security links, and authorized admin shortcut.
- [ ] Add distinct empty states for no enrollment, no active course, and no certificate.
- [ ] Run tests, direct-query count checks, lint, and role-fixture browser QA at all viewports.

### Task 4: Course list filters and completeness model

**Files:**
- Create: `admin/inc/courses/filters.php`
- Create: `admin/inc/courses/completeness.php`
- Modify: `admin/inc/courses/partials/data.php`
- Modify: `admin/inc/courses/partials/view/list.php`
- Test: `tests/course_filters_test.php`
- Test: `tests/course_completeness_test.php`

**Interfaces:**
- Produces: `courses_filters(array): array`, `courses_filter_sql(array,array): array`, `courses_completeness(array): array`.
- Consumes: detected course schema, chapter/module counts, publication state, current authorization.

- [ ] Write failing filter tests for `q`, status, expertise/group/category and prepared parameter order; write completeness tests for missing title, structure, material, evaluation, and publication readiness.
- [ ] Implement normalized filters and prepared predicates without interpolating user values.
- [ ] Extend the data partial with filtered aggregates and remove arbitrary list limits while preserving ordering.
- [ ] Redesign the list with Phase 1 page header, “Buat Kursus”, URL-preserved filters, result count, desktop table/mobile cards, completeness and status badges, and named confirmations.
- [ ] Run course tests, authorization regression, lint, and search/filter browser interactions.

### Task 5: Five-step course editor shell

**Files:**
- Modify: `admin/inc/courses/page.php`
- Modify: `admin/inc/courses/partials/view/editor.php`
- Modify: `admin/inc/courses/partials/view/editor/layout_start.php`
- Modify: `admin/inc/courses/partials/view/editor/form_actions.php`
- Modify: `admin/inc/courses/partials/view/editor/scripts.php`
- Test: `tests/course_editor_step_test.php`

**Interfaces:**
- Consumes: `courses_ui_step`, `courses_completeness`, current course/chapter/module data and existing action redirects.
- Produces: stable `course_id` + `step=basic|structure|media|evaluation|publish` URLs and progressive dirty-state behavior.

- [ ] Write failing tests for step normalization, preserved course ID/filter return URL, authorized preview visibility, and invalid-step fallback.
- [ ] Render persistent five-step navigation, course identity/status, completeness summary, current-step heading, and mobile step selector.
- [ ] Route existing fields into the relevant step without renaming POST actions or database columns.
- [ ] Preserve editor step after every action redirect and flash; add a dirty-state marker and before-unload warning without client autosave.
- [ ] Add sticky save/cancel actions that do not obscure content and a real preview link only when the existing learner route can resolve the course.
- [ ] Run tests, lint, save/refresh/back browser flows, keyboard navigation, and overflow checks.

### Task 6: Chapter, module, lesson structure workflows

**Files:**
- Modify: `admin/inc/courses/partials/view/editor/section_fields.php`
- Modify: `admin/inc/courses/partials/view/editor/chapter_module_add.php`
- Modify: `admin/inc/courses/partials/view/editor/modals.php`
- Modify: `admin/inc/courses/partials/actions/chapter.php`
- Modify: `admin/inc/courses/partials/actions/module.php`
- Test: `tests/course_structure_actions_test.php`

**Interfaces:**
- Consumes: existing `save/add/delete_*_basic` actions, CSRF, course authorization, and editor step URLs.
- Produces: explicit parent context, keyboard ordering alternatives where supported, named deletion consequences, and safe lesson-type field visibility.

- [ ] Write failing tests for entity authorization, normalized IDs/order values, delete confirmation metadata, and redirects returning to `step=structure`.
- [ ] Rebuild nested structure as collapsible entity cards showing hierarchy, type, status, counts, and direct edit/add actions.
- [ ] Add accessible move-up/move-down controls only where current ordering columns/actions support them; do not invent drag-only persistence.
- [ ] Make lesson type descriptions and conditional fields explicit; block or confirm type conversion when stored media/evaluation data would be lost.
- [ ] Strengthen action error messages and stable redirects without changing mutation semantics.
- [ ] Run tests plus create/edit/reorder/delete QA course structure transaction, then remove fixtures.

### Task 7: Unified presentation, video, and file management

**Files:**
- Create: `admin/inc/courses/media.php`
- Modify: `admin/inc/courses/partials/actions/helpers.php`
- Modify: `admin/inc/courses/partials/actions/video_manager.php`
- Modify: `admin/inc/courses/partials/actions/presentation_manager.php`
- Modify: `admin/inc/courses/partials/view/editor/video_directory.php`
- Modify: `admin/inc/courses/partials/view/editor/scripts.php`
- Test: `tests/course_media_domain_test.php`
- Test: `tests/course_media_integration_test.php`

**Interfaces:**
- Produces: `courses_media_safe_filename(string,string,array): string`, `courses_media_filter(array,string): array`, `courses_media_attach_selection(array,string): array`, and repository item metadata.
- Consumes: existing local video/presentation directories and upload helpers; no external storage.

- [ ] Write failing tests for collision suffixes, path traversal rejection, allowed extensions/types, search filters, attach-vs-delete distinction, and same-request uploaded selection.
- [ ] Implement media helpers with repository boundary checks and filename-specific errors.
- [ ] Use helpers in video/presentation mutations; require explicit physical-delete confirmation and keep detach separate.
- [ ] Redesign media UI with search, type/status filters, tiles, preview metadata, selected state, file validation, upload progress enhancement, and same-flow selection.
- [ ] Run domain/integration tests and a real inactive-course upload for video/presentation fixtures; verify references, then clean rows/files.

### Task 8: Evaluation, publication readiness, and learner surfaces

**Files:**
- Create: `inc/learning_ui.php`
- Modify: `pages/learning/index.php`
- Modify: `pages/learning/course/index.php`
- Modify: `pages/learning/course/classroom.php`
- Modify: `pages/learning/course/quiz.php`
- Modify: `pages/learning/course/exam.php`
- Modify: `pages/learning/course/essay.php`
- Modify: `pages/learning/course/resources.php`
- Modify: `pages/learning/course/slides.php`
- Modify: `pages/learning/course/certificate.php`
- Modify: `admin/inc/courses/partials/view/editor/section_fields.php`
- Test: `tests/learning_ui_domain_test.php`
- Test: `tests/course_publication_readiness_test.php`

**Interfaces:**
- Produces: `learning_status_label`, `learning_next_action`, `learning_progress`, and publication readiness items linked to editor steps.
- Consumes: current progress, lock, assessment, result, certificate, and publication data without changing semantics.

- [ ] Write failing tests for current/completed/locked labels, progress bounds, supported retry/result states, publication missing-item links, and certificate identity preservation.
- [ ] Implement learner render helpers with no mutation/query logic.
- [ ] Apply the account/course visual system to course index and classroom navigation with content-first keyboard order and explicit next action.
- [ ] Redesign quiz/exam/essay forms with duplicate-submit prevention, clear constraints, result/retry feedback, and unchanged grading actions.
- [ ] Redesign resource/slides/certificate surfaces responsively while preserving file URLs, print behavior, and certificate identifiers.
- [ ] Add publication readiness checklist and explicit publish/unpublish confirmation in the editor using only current server capabilities.
- [ ] Run learner/publication tests plus enrolled/completed/locked browser fixtures and print/certificate smoke.

### Task 9: Security, accessibility, regression, documentation, and deployment

**Files:**
- Modify: `README.md`
- Verify: all Phase 1 and Phase 2 files.

**Interfaces:**
- Produces: deployed Phase 2 on production and Tailnet with matching hashes and no QA residue.
- Consumes: all previous tasks and existing Docker/systemd deployment.

- [ ] Rebuild Tailwind and lint every modified PHP file inside `inosakti-cloud-web`.
- [ ] Run every applicable existing/new PHP test explicitly; separately report pre-existing inventory-agent environment failures if still unreproducible.
- [ ] Run Playwright at 1440 × 900, 768 × 1024, and 390 × 844 across login/register/forgot, portal roles, course list/five editor steps, structure/media/evaluation/publication, learner variants, and Phase 1 surfaces.
- [ ] Verify page identity, meaningful content, no fatal/framework overlays, console health, screenshots, 44 px primary targets, keyboard/focus behavior, confirmation outcomes, and no horizontal overflow.
- [ ] Run real QA authentication mocks and inactive-course/media lifecycle; remove database rows, files, sessions, screenshots from repo, and temporary artifacts.
- [ ] Copy only scoped source and built CSS to `inosakti-cloud-web`; compare SHA-256 hashes.
- [ ] Smoke-test `https://inosakti.com`, Tailnet `https://pc-inosaktiserver.tail75a17f.ts.net:10000`, authentication redirects, admin routes, learner routes, storefront/checkout, and confirm `inosakti-order-expiry.timer` remains active in user scope.
- [ ] Document account/LMS component patterns, test commands, media safety, deployment scope, and Phase 2 maintenance rules in `README.md`.
