# InoSakti Admin UX Redesign — Phase 2 Final Design

## Objective

Complete the InoSakti administration experience established in Phase 1 by redesigning authentication, role-specific portal surfaces, course/LMS administration, and all presentation, video, and file workflows. A first-time non-technical operator must be able to understand the next action, safely manage content, and recover from mistakes on desktop, tablet, or mobile without losing existing data or business behavior.

“10/10 review” is defined by measurable acceptance gates: every primary workflow completes without ambiguity, destructive actions explain their consequence, all supported screens work at 390/768/1440 px, keyboard operation is complete, no relevant console errors occur, existing authorization remains enforced server-side, and all automated/regression checks pass.

## Scope

Phase 2 covers:

- admin and public login;
- registration, email OTP verification, resend, expiry, and recovery states;
- role-specific user portal and links into administration;
- course list, creation, editing, publication, ordering, and deletion states;
- chapters, modules, lessons, and all supported lesson variants;
- presentation, video, and file/media selection and management;
- quizzes, exams, essays, resources, slides, classroom, certificates, and progress-facing course surfaces;
- shared confirmation, validation, empty, loading, disabled, upload, and success/error feedback patterns;
- final responsive, accessibility, authorization, compatibility, and deployment regression.

Phase 1 products, orders, blog, users, dashboard, pricing, cart, checkout, QRIS, and payment expiry remain regression scope but are not redesigned again unless a shared-component change requires a targeted adjustment.

## Design Principles

1. **One obvious next action.** Each page leads with its purpose and primary action. Secondary and destructive actions are visually subordinate.
2. **Progressive disclosure.** Complex course editing is divided into understandable steps; advanced fields remain available without overwhelming new operators.
3. **Safe by default.** Authorization and validation remain server-side. Destructive actions name the affected entity and outcome. Duplicate submission is prevented.
4. **No invisible state.** Saved, unsaved, uploading, processing, expired, blocked, draft, incomplete, and published states are explicit in Indonesian.
5. **Compatible evolution.** Existing PHP/mysqli actions, URLs, database records, uploads, course progress, certificates, and role rules remain valid.
6. **Responsive parity.** Mobile is an intentional workflow, not a compressed desktop view.

## Visual System

Phase 2 extends the approved Phase 1 system:

- deep navy `#06133F` for identity and navigation;
- electric blue `#0868E8` for primary actions and progress;
- cyan `#18C4F5` for focus and informational emphasis;
- cool white/silver neutrals for content surfaces;
- red-orange only for destructive or blocking states;
- Plus Jakarta Sans and the existing type hierarchy;
- minimum practical interactive target of 44 × 44 px;
- WCAG AA-oriented contrast, visible focus, reduced-motion support, and text-based status indicators.

No second visual language is introduced for LMS or authentication.

## Authentication Experience

### Login

Admin and public login use the same branded account shell with context-appropriate destination text. The form includes:

- email and password labels that remain visible;
- password visibility control with an Indonesian accessible name;
- clear validation next to the affected field and a summary for blocking errors;
- disabled/submitting state and no duplicate requests;
- remembered-login explanation where supported;
- direct recovery, registration, and safe return links;
- neutral error language that does not leak account existence.

Successful authentication redirects through the existing role rules. Unauthorized destinations remain blocked server-side.

### Registration and OTP

Registration becomes a short staged flow: account details, OTP verification, then success/next destination. OTP screens show the masked destination, expiry state, resend availability, attempt feedback, and a change-email path. Existing OTP TTL, attempt limits, rate limits, logging, and cookie behavior remain authoritative.

Expired, invalid, rate-limited, mail-failure, already-verified, and session-loss states each provide a clear recovery action. Passwords and OTP values never appear in logs, HTML attributes beyond the current input, or client storage.

## Role-Specific Portal

The portal answers “what can I continue now?” and adapts to the current role.

Common content:

- user identity and role summary;
- active/enrolled courses with progress and next lesson;
- completed courses and certificates where available;
- recent meaningful activity using only available timestamps;
- profile/security actions already supported;
- administration shortcut only when authorization permits it.

Empty states distinguish “not enrolled”, “no active course”, and “no certificate”. Portal cards link to real destinations and never expose controls solely through client-side role checks.

## Course Administration Information Architecture

### Course List

The list supports search, publication state, expertise/category/group filters supported by current data, visible result count, and URL-preserved filters. Desktop uses a scannable table/grid; mobile uses entity cards. Each course displays title, status, structure completeness, relevant counts, updated date where available, and the next management action.

The primary action is “Buat Kursus”. Edit, duplicate if already supported, publish/unpublish, and delete are distinct. Phase 2 does not invent duplicate functionality if the server does not currently provide it.

### Course Editor

The editor is organized into a persistent step navigation:

1. Informasi dasar
2. Struktur kursus
3. Materi dan media
4. Evaluasi
5. Publikasi

The URL or server state identifies the selected course and step so refresh/back navigation remains safe. On small screens the step navigation becomes a compact progress selector.

The editor shows:

- course identity and publication badge;
- completeness summary with actionable missing requirements;
- saved/failed feedback after every mutation;
- an explicit “Lihat sebagai peserta” route only where a real preview exists;
- sticky local actions that do not obscure content;
- no client-only autosave of authoritative content. A visual dirty-state indicator may warn before navigation, while persistence continues through existing server actions.

## Chapters, Modules, and Lessons

Structure uses nested cards with clear hierarchy, counts, and ordering controls. Operators can add, edit, reorder, and remove entities using existing server capabilities.

- Every level names its parent context.
- Collapsed state reduces density without hiding status.
- Reordering has keyboard-accessible up/down alternatives even if drag enhancement exists.
- Delete confirmation names the entity and explains cascade effects supported by current behavior.
- Empty chapter/module states provide the next valid creation action.
- Lesson type selection explains the resulting participant experience before saving.

All supported variants—video, presentation/slides, quiz, exam, essay, classroom, resources, and other schema-backed types—render only relevant fields. Switching type must not silently destroy stored data; any destructive conversion requires explicit confirmation or is blocked.

## Media Management

Presentation, video, and file workflows share one interaction model while preserving their existing storage/actions:

- repository search and type/status filters;
- upload selection with filename, size, validation, and progress feedback where the transport exposes progress;
- immediate preview for supported images/presentations/video metadata;
- newly uploaded media becomes selected in the originating editor during the same successful workflow;
- collision-safe names and visible duplicate/collision feedback;
- explicit distinction between detaching media from a lesson and deleting the physical repository file;
- filename-specific failure messages and no silent partial success;
- accessible selection controls and mobile-friendly preview panels.

The redesign will not introduce a new external storage provider. Existing local paths and references remain valid.

## Evaluation and Publication

Quiz, exam, and essay editors use consistent question cards, answer/score fields, validation, and ordering controls. Supported passing score, duration, attempt, and feedback rules remain unchanged.

Publication is a deliberate final step with a readiness checklist derived from current data. Missing required information links back to the relevant editor section. Publishing/unpublishing states explain participant impact and require confirmation. Server-side rules remain the final authority even if client markup is manipulated.

## Learner-Facing Course Surfaces

Existing course index, classroom, lesson variants, exams, quizzes, essays, resources, slides, and certificates receive the shared account/course visual system without changing grading or progress semantics.

- Course navigation clearly shows completed/current/locked where current data supports it.
- The primary content remains first in reading and keyboard order.
- Progress and next action are visible without relying on color.
- Assessment submissions prevent duplicates and provide explicit result/retry states supported by existing rules.
- Certificates remain printable and retain their existing identifiers/data.

## Shared Architecture

The implementation remains server-rendered PHP with progressive vanilla JavaScript enhancement.

- `admin/inc/layout.php` and `admin/inc/ui.php` remain the shared admin foundation.
- A focused authentication/account layout owns login/registration/OTP presentation without duplicating security logic.
- Course page orchestration remains under `admin/inc/courses/`; large partials are split only when a unit has one clear responsibility.
- Shared LMS view helpers render step navigation, status/completeness badges, entity headers, empty states, and media selectors without issuing database queries.
- Existing action files remain server-side mutation boundaries and receive only targeted validation/redirect improvements.
- Learner-facing shared components live in focused includes rather than being copied across every lesson page.
- Tailwind tokens/classes extend the Phase 1 build and do not introduce runtime CDN dependencies beyond existing fonts/icons.

## Data Flow and Error Handling

Every mutation follows:

1. authorize current user and entity scope;
2. verify CSRF and normalize input;
3. validate required fields and file constraints;
4. execute the existing transactional mutation;
5. redirect to a stable entity/step URL;
6. render one explicit success or recovery message.

Validation failure preserves safe input and editor context wherever current request architecture permits it. Database, filesystem, mail, and upload failures do not expose credentials or stack traces to users. Partial multi-file failures report affected filenames and avoid claiming full success.

## Accessibility and Responsive Acceptance

- Complete keyboard path through login, OTP, portal, course list/editor, structure controls, media selectors, and publication.
- Semantic labels, headings, field descriptions, error associations, and Indonesian accessible names.
- Focus trapping/restoration for dialogs and drawers; Escape and backdrop close enhancement dialogs.
- Mobile layouts at 390 px have no document-level horizontal overflow.
- Tablet at 768 px and desktop at 1440 px preserve hierarchy and reachable actions.
- Tables have mobile alternatives; nested editor structures do not depend on horizontal scrolling.
- Reduced-motion users do not receive non-essential animation.
- JavaScript-enhanced controls retain a server-readable fallback wherever the underlying workflow supports it.

## Security and Compatibility Gates

- Existing role checks continue to protect admin, course, media, portal, and learner routes.
- CSRF remains mandatory for mutations.
- OTP attempt/rate/expiry behavior remains enforced server-side.
- File extensions, MIME/type rules, safe basenames, and repository boundaries remain validated server-side.
- No secrets, purchase prices, OTPs, password material, or private filesystem paths are exposed in public markup.
- Existing course IDs, slugs, progress, assessment attempts, certificates, and media paths remain compatible.
- Phase 1 commerce and public storefront behavior must pass regression tests after shared layout/CSS changes.

## Testing Strategy

### Domain and server tests

- authentication redirect and role rules;
- OTP expiry/attempt/rate/recovery helpers;
- portal action visibility by role;
- course filter normalization and completeness calculation;
- chapter/module/lesson action authorization and input validation;
- media selection merge, collision, invalid upload, detach/delete distinction;
- assessment and publication action eligibility;
- all existing Phase 1 tests.

### Integration tests

- login and OTP state transitions using safe QA fixtures/mocks without sending real mail;
- create an inactive QA course, add chapter/module/lesson/media, verify persistence and ordering, then clean up;
- verify invalid media upload does not create misleading state;
- verify publish readiness and server rejection of invalid transitions;
- verify role-specific portal and learner access;
- clean all QA database rows, files, sessions, and temporary artifacts.

### Browser QA

Use Playwright because the native Browser plugin is unavailable. Validate 1440 × 900, 768 × 1024, and 390 × 844 viewports for authentication, portal, course list/editor steps, media manager, learner course variants, and Phase 1 regression surfaces. Check page identity, meaningful content, framework/fatal overlays, console health, screenshots, primary interactions, keyboard focus, dialogs/drawers, upload selection, no overflow, and logout/session recovery.

## Delivery Slices

1. Phase 2 shared helpers, account shell, and authenticated navigation.
2. Login, registration, OTP, and role-specific portal.
3. Course list, filters, completeness model, and course-editor shell.
4. Chapters, modules, lessons, and ordering workflows.
5. Presentation/video/file media workflows.
6. Assessments, publication readiness, and learner-facing course surfaces.
7. Full authorization/accessibility/responsive regression, documentation, cleanup, and deployment to production and Tailnet.

Each slice must leave the application runnable and reuse existing business rules. Deployment is complete only when source/container hashes match, public and Tailnet smoke tests pass, the order-expiry timer remains active, and no QA residue remains.

## Explicit Non-Goals

- replacing PHP/mysqli with a JavaScript SPA or new backend framework;
- introducing new payment, storage, email, grading, or certificate providers;
- inventing course duplication, autosave, audit history, or collaborative editing when no server capability exists;
- changing current authorization policy or assessment semantics without a separate approved requirement;
- deleting or rewriting existing user/course/media data to fit the redesign.
