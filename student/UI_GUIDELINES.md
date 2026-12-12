# Student Portal — Design, Implementation & Team Handover

> Part 2: Student Feedback Submission Engine · FeedbackSys  
> Working branch: `part2-student-feedback`  
> Status: student implementation complete for the planned desktop college demonstration; integration approval and remaining QA pending.  
> Latest code baseline reviewed and locally linted: `adc6f28` (12 December 2026). Historical QA records below retain their original baseline.

This is the living reference for teammates developing the Teacher and Admin portals. It explains what Part 2 does, how its data connects to the rest of the system, the design decisions already implemented, and the standards proposed for the final integrated application. Refer to [part2.md](../part2.md) for the original assignment checklist.

## Current handover status — 12 December 2026

The seven implementation components listed in the original [Part 2 checklist](../part2.md) are present: catalog, submission form, dashboard, history, detail, TXT download (with a separate browser PDF receipt), and profile. The original root checklist is an earlier planning snapshot; its unchecked boxes are not the current implementation status. Leave the root file to team coordination. For handover, use this guide, the `part2-student-feedback` branch and the reviewed code baseline. Do not merge into the team's base branch without approval.

**Local demonstration:** use the shared login and a verified test student, show Overview, Course Catalog, the rating form, My Feedback, read-only details, receipt and profile in desktop Safari. The current demo student has three of six eligible assignments completed (50%). A new installation will not necessarily have these local demo records.

**Outstanding:** long/multilingual PDF pagination and full 4,000-character persistence were not tested end-to-end; mobile/tablet testing is deferred until after the college submission. Other browsers, comprehensive accessibility/security assessment, teacher/admin integration and reviewed/resolved transitions, shared Bootstrap debugging maps, stronger shared password policy and session revocation require additional checks or coordination. No production-readiness or full WCAG/security compliance claim is made.

## 1. Scope and responsibilities

- Part 1: shared infrastructure, database, authentication and course management.
- Part 2: student course discovery, survey submission, dashboard, history, details, receipt and profile.
- Part 3: teacher portal, admin feedback moderation and analytics.
- Keep Part 2 changes in `student/`. Coordinate with teammates before changing shared files, schema, authentication or global styles. The student portal is the visual reference, not a replacement for teacher/admin business logic.
- A merge does not automatically make the portals visually identical. Reuse common patterns deliberately and perform an integration review.

## 2. Technology and file map

PHP 8.2, MySQL 8.0, HTML, local Bootstrap CSS/JS, JavaScript, Docker/Podman Compose. Reuse existing shared header, footer, authentication and theme switcher. Avoid new CDNs and dependencies unless the team agrees.

| File | Purpose |
| --- | --- |
| `dashboard.php` | Student KPIs, completion percentage, quick actions and five recent submissions |
| `catalog.php` | Course search, department/semester filters, faculty and eligibility |
| `feedback_submit.php` | Dynamic ratings, required general comments, validation and transactional submission |
| `my_feedback.php` | Current student's submission history and actions |
| `feedback_detail.php` | Read-only ratings, comments and current status |
| `download_feedback.php` | Authorized downloadable UTF-8 text receipt (fallback) |
| `receipt.php` | Ownership-scoped print-ready receipt preview |
| `receipt.css` | Standalone light A4 print and responsive screen styling |
| `receipt.js` | Browser print / Save as PDF action |
| `profile.php` | Academic information, name/phone updates, password change |
| `_helpers.php` | Student authentication integration, escaping, CSRF checks, ownership-scoped queries, status mapping |
| `_navigation.php` | Student navigation and active-page state; loads student stylesheet |
| `portal.css` | Role-local theme-aware component styling |
| `survey.js` | Live answered-question progress and Unicode comment character counter |
| `profile.js` | Password visibility controls and advisory length/match guidance |
| `UI_GUIDELINES.md` | This living design, testing and handover reference |

## 3. Functional workflow and integration contract

Student login → Overview → Course Catalog → Give Feedback → My Feedback → View Details / Download Receipt.

- Catalog defaults to the student's department and semester; other courses can be browsed, but feedback requires matching department, semester and section and a verified assigned teacher.
- Survey questions are fetched from `questions`, not hardcoded. One rating (1–5) per question and nonblank general comments (up to 4,000 Unicode code points after trimming and normalizing line endings) are required.
- Successful submission creates one `feedback` row and one `feedback_answers` row per question, then redirects to history with a success message.
- The unique key on `feedback(student_id, assignment_id)` prevents duplicate submissions, supported by PHP checks and transactions. The rating check and answer uniqueness are also enforced in the shared schema.
- General comments are stored once in `feedback_answers.answer_text` on the first question's answer. Treat them as **general comments**, not as comments specifically about that question. Do not duplicate them or assume a separate comments column exists.
- Status values: `submitted` → `reviewed` → `resolved`. The student can read status; moderation belongs to Part 3. The present schema has a submission timestamp but no separate review/resolution timestamp. Do not invent timestamps or claim a historical audit trail.
- Dashboard total/pending/reviewed/resolved counts come from the logged-in student's feedback. Completion = completed eligible assignments / all currently eligible assignments, rounded to a whole percent; zero eligible assignments shows 0% and an explanatory message.
- Profile: name and phone are editable; academic information and email are read-only here. Password update requires current password verification and matching new passwords, minimum six characters and maximum 72 bytes under current project rules. Recommend longer unique passwords.
- Receipt supports an authorized A4 print view for browser Save as PDF, plus a downloadable UTF-8 TXT fallback. A direct server-generated PDF attachment is not implemented.

### Shared database relationships

```text
users (student) ── feedback ── feedback_answers ── questions
                      │
              course_assignments
                 │           │
               courses   users (teacher)
```

| Table | Integration notes |
| --- | --- |
| users | Roles, verification, profile and academic fields |
| courses | Course code, name, department, semester, section |
| course_assignments | Links courses to teachers; use assignment_id as the feedback target |
| questions | Dynamic standard survey questions |
| feedback | Student, assignment, status, submitted_at |
| feedback_answers | Question, rating, optional answer_text |

Teacher queries must be restricted to their own course assignments; student identity and individual comments must follow the agreed confidentiality policy. Admin moderation is role-restricted. Do not trust user-supplied IDs or copy student queries without adapting authorization. Use real database aggregates, avoid hardcoded KPIs, and coordinate any schema migration.

## 4. Design direction

Modern, minimal academic SaaS: eye-catching through colour balance, readable typography, meaningful icons, orderly spacing and strong hierarchy — not decorative clutter. Keep the FeedbackSys logo, shared header/footer, Bootstrap foundation, and Light / Dark / Auto switcher consistent across roles. Role content and metrics differ.

### 4.1 Proposed final colour palette

These are the agreed design targets. The student stylesheet now applies the page, card, text, border and primary palette locally using Bootstrap variable overrides. Light secondary text uses #475569 instead of #64748B for extra contrast; dark primary text uses #93C5FD for action readability. Shared header/footer and other roles remain on their existing theme. Verify actual foreground/background combinations before release.

| Token / meaning | Light target | Dark target |
| --- | --- | --- |
| Page background | `#F8FAFC` | `#0F172A` |
| Card surface | `#FFFFFF` | `#1E293B` |
| Main text | `#0F172A` | `#F1F5F9` |
| Secondary text | `#64748B` | `#94A3B8` |
| Border | `#E2E8F0` | `#334155` |
| Primary accent | `#2563EB` | `#60A5FA` |

Semantic reference hues:

| Colour | Reference | Usage |
| --- | --- | --- |
| Royal blue | `#2563EB` | Primary actions, active navigation, available courses and progress |
| Emerald | `#059669` | Successful actions and resolved feedback |
| Amber | `#D97706` | Pending review / submitted status |
| Sky blue | `#0284C7` | Reviewed status and information |
| Slate | `#64748B` | Unavailable or neutral states |
| Crimson | `#DC2626` | Errors and destructive actions |

Use these as semantic hues, not necessarily text colours. Choose lighter/darker accessible variants for each theme. White-on-amber or white-on-light-green may not be legible. Prefer dark text on light tints and light text on dark tints, with verified contrast. Use the 60–30–10 balance as a flexible heuristic: mostly neutral backgrounds and surfaces, restrained accents. Do not assign different meanings to the same status across roles.

**Implemented student status convention:** amber for submitted/pending review, sky for reviewed, emerald for resolved. The dashboard, catalog, history and details use the same pill styling with readable labels. Green success alerts remain separate from status badges.

### 4.2 Component and layout standards

| Component | Standard |
| --- | --- |
| Typography | Existing system/Bootstrap font stack, one clear H1 page title, H2 sections, readable descriptions; use tabular numerals for KPIs |
| Spacing | Bootstrap `g-3`, `p-3` / `p-4`, `mb-4` between major sections; consistent alignment |
| Cards | Subtle borders, restrained shadows, current portal radius .9rem; equal heights for metric cards |
| Buttons/inputs | Current portal radius .55rem; one clear primary action; outline secondary actions |
| Navigation | Overview / Course Catalog / My Feedback / My Profile; active background tint, aria-current, wrapping tabs |
| Icons | Consistent local stroke-based SVGs; decorative icons aria-hidden; text labels for actions |
| Tables | Responsive wrapper, subtle header surface, aligned columns, hover state, clear empty state |
| Ratings | Five clearly labelled options, single selection per question, visible selected and keyboard focus states |
| Progress | Accurate text count plus rounded bar; no fake data or colour-only information |
| Forms | Visible labels, required indicators, actionable validation, retain non-sensitive inputs when appropriate |
| Feedback | Consistent success/error alerts, status labels and clear next actions |
| Motion | Minimal; respect prefers-reduced-motion |

### 4.3 Reuse for Part 3

- Current CSS is scoped using `main:has(.student-portal-nav)` and student-prefixed selectors; do not include it blindly on unrelated pages. Use role-specific equivalents or coordinate extracting shared classes/tokens into a common stylesheet.
- Use Bootstrap theme variables such as `--bs-body-bg`, `--bs-tertiary-bg`, `--bs-border-color`, `--bs-primary-bg-subtle` and `--bs-primary-text-emphasis`.
- Adapt the student dashboard metric-card pattern for teacher/admin metrics (assigned courses, responses, average rating, moderation counts) using their own authorized data.
- Keep the same component proportions and theme semantics. Use the existing local assets.
- Aim for WCAG 2.2 AA contrast (4.5:1 normal text, 3:1 large text and relevant UI indicators), keyboard navigation, visible focus and touch-friendly targets. These are acceptance targets, not certification.
- Verify widths around 375px, 768px and desktop. Allow tables to scroll within their own wrapper rather than the whole page.

## 5. Security and code quality

Implemented protections observed in Part 2 source and shared schema: student authentication integration; prepared SQL queries; output escaping; CSRF verification for POST operations; server-side eligibility checks; transactional writes; duplicate guards and database uniqueness; ownership-scoped feedback history/detail/download; current-password verification and password hashing; session ID regeneration after password change; private receipt no-store header.

These are implementation observations, not a completed penetration test.

- Keep server-side authorization and validation authoritative, even when JavaScript is disabled.
- Do not expose passwords, OTPs, tokens, SMTP configuration or real student data in commits, screenshots or demo receipts.
- Local OTP display is a shared authentication development-mode feature, not a Part 2 change. Do not deploy it as a production verification mechanism.
- Use consistent error messages, avoid displaying database exceptions to users, and log errors server-side.
- Confirm cross-account access is denied for both details and downloads; test invalid IDs, unauthorized roles, forged submissions, duplicate requests, CSRF and unexpected rating inputs.
- Coordinate password policy, session revocation and production configuration with the group.

## 6. Local setup and demo testing

Run from the cloned project root on the student's development machine:

```bash
git fetch origin
git switch part2-student-feedback
git pull --ff-only origin part2-student-feedback
docker compose up -d --build
docker compose ps
```

For a new clone, if `config/mail.php` is missing, copy the example without overwriting existing settings: `cp -n config/example.mail.php config/mail.php`. Keep local credentials private. The schema initializes on first boot; do not remove volumes to troubleshoot unless data loss is explicitly intended.

Open `http://localhost:8000`, register a test student and complete local verification. Use the normal login page and navigate to the student dashboard.

Demo data used during development: 10 sample courses, 12 survey questions, 3 verified test teachers with course assignments; BCA Semester 5 Section A student has 6 eligible assignments. Three test submissions (Cyber Security, PHP with MySQL and Database Management) were observed in history on 12 December. These are local test records, **not** production data or guaranteed data in another teammate's database. A fresh database needs appropriate courses, questions and verified teacher assignments. Use the agreed admin/seed process; do not commit test passwords or rely on numeric IDs being identical across machines.

PHP syntax check:

```bash
docker compose exec app find student -name '*.php' -exec php -l {} \;
```

After updates, refresh Safari without cache (Option + Command + R). No container rebuild is usually needed for mounted source edits.

## 7. Verification record

Based on the local screenshots and manual tests shared during development. Update this table as work continues.

| Check | Result |
| --- | --- |
| Git pull through 3123bf8 and PHP lint | Passed; nine PHP files |
| Local Docker app / database and student login | Passed initial checks |
| Catalog default listing, eligibility and submitted state | Observed working |
| Survey dynamic 12 questions and ratings | Observed working |
| Database persistence | First submission confirmed with 12 answers and average 4.33 |
| History and details | Initial display verified |
| TXT receipt | Download opened successfully |
| A4 PDF receipt | Safari export passed for the 12-question sample; one portrait page, 100% scale, selectable text, no visible clipping or browser headers/footers |
| Dashboard counters and 1 of 6 completion (17%) | Observed before second submission |
| Profile name and phone update; displayed session name | Passed initial checks |
| Incorrect current password and mismatch rejection | Passed manual checks |
| Password update, old password rejected, new password login | Passed manual sequence |
| Dashboard light/dark, catalog dark, survey dark | Initial desktop visual review passed |
| Updated rating selection and 4 of 12 progress | Observed working |
| Submission after UI update | Success alert and two entries observed |
| Live comment counter | Passed English, Bengali and emoji tests on 12 December |
| Full survey completion / validation edge cases | Representative submission and length/required-field tests passed; full concurrent and integration cases pending |
| Final dashboard metrics after second submission | Passed: 2 of 6 (33%), 2 pending, 0 reviewed, 0 resolved in both desktop themes |
| Mobile, keyboard, measured contrast, all pages in both themes | Pending |
| Comprehensive security and role integration | Pending |

## 8. Premium refinement backlog

- [ ] Apply agreed colour tokens and semantic status mapping consistently; verify contrast.
- [ ] Refine dashboard hierarchy and catalog status summaries, search/filter and empty states.
- [ ] Refine survey field-level validation, completion indicator visibility and submission confirmation; the comment limit now uses Unicode code points; the representative validation checks passed (see final record below).
- [x] Implement feedback history polish: status filters, average ratings and actions (initial light-mode QA passed).
- [x] Implement details with overall average, separate general comments and status sequence (initial light-mode QA passed).
- [x] Implement A4 print / Save as PDF receipt with ownership checks and TXT fallback (sample Safari PDF export and single-page A4 pagination QA passed; long/multilingual comments and authorization edge cases pending). Direct server-side PDF attachment remains a separate possible enhancement.
- [x] Refine profile layout and add advisory password length/match guidance without changing shared authentication rules (local QA pending).
- [ ] Agree on human-readable dates and explicit timezone handling; current timestamps are database values, not necessarily browser-local.
- [ ] Test mobile/tablet, light/dark/auto, keyboard, empty/error states, long names and multilingual comments.
- [ ] Complete negative security tests and final code review.
- [ ] Document final implementation and coordinate integration with Part 1 and Part 3.

## 9. Handover and merge checklist

- Review `part2.md`, the current student implementation and this guide before starting Part 3.
- Coordinate changes to shared CSS/schema/auth; keep role-specific code isolated.
- Develop on separate feature branches and use reviewed pull requests. Do not force-push or commit secrets, macOS metadata or local-only config.
- After Part 2 is approved, integrate with the agreed base branch and let teammates branch from the agreed integrated version.
- Test Student → database → authorized Teacher/Admin → moderation status → Student history/dashboard/receipt end-to-end using demo accounts.
- Verify the same branding, colour semantics, controls, spacing, navigation, theme and responsive patterns across all three portals.
- Update this guide and the original task checklist only as features and tests are actually completed.

Quality over speed: finish working features, consistent visual design, accessibility, security and maintainability before marking the project ready.

## Receipt export and latest verification

- Dashboard: 2 submissions, 2 pending, 0 reviewed, 0 resolved; 2 of 6 eligible assignments (33%) confirmed in light and dark modes.
- My Feedback: two rows, PHP with MySQL 4.25/5 and Cyber Security 4.33/5; amber submitted status and human-readable database times displayed. Reviewed (0) filter correctly showed 0 of 2 and an informative empty state. Clear filter followed by details navigation worked.
- Feedback Details: PHP with MySQL reference #2, 12 ratings totaling 51 (4.25/5), correct selected ratings and general comments separate, submitted stage visible. Reviewed/resolved transitions remain to test with Part 3. Dark-mode details and measured contrast remain pending.
- Shared dark header still uses its existing grey; coordinate navy branding across roles during integration.
- New `receipt.php`, `receipt.css`, `receipt.js`: standalone white A4 receipt with navy typography, blue accent, status pill, reference, course/instructor, database submission date, calculated average, every rating and comments. No student email, roll number or password included. Existing ownership-scoped helper and private/no-store response used; escaped content; no external resources. PDF receipt opens preview; Print / Save as PDF invokes browser print. TXT remains on details and preview. No Composer or Docker changes. Browser pagination and availability of script-specific fonts may vary; verify output, long comments and unauthorized IDs before release.

### PDF export acceptance record — 11 December 2026

- Local pull through `ee3a6da`: ten student PHP files passed syntax checks. Receipt preview and Safari print action worked.
- Actual exported sample PDF inspected: 595 × 842 pt (A4 portrait), 1 page, 39,226 bytes, extractable text. All 12 responses, reference, course, instructor, submitted status, average 4.25/5 (51/12), full general comments and footer present. No visible clipping or overlap; navy/royal-blue/slate branding and amber status retained.
- Recommended Safari settings: A4, Portrait, 100% scaling, all pages, print backgrounds enabled, browser headers/footers disabled; choose PDF → Save as PDF. No printer or extra dependency required. The result is browser-generated, not a direct server PDF download.
- Privacy: browser-generated PDF metadata can include the local account's author name. The private-copy label is not encryption or access control once exported. Review metadata before external sharing; never commit private receipt files.
- Scope of pass: one representative desktop Safari export. Long or multilingual comments, multi-page layout, other browsers, ownership denial and mobile receipt testing remain pending. Do not mark the full security/accessibility audit complete on this basis.

## Profile refinement — 11 December 2026

- Profile screenshot review: existing light mode, editable contact details and password controls visible. Updated student-local styling now separates identity, institution-managed academic details, contact information and account security; more visible field borders, mobile-friendly controls and semantic colours reuse the established palette.
- `profile.js` moves visibility controls out of inline script and adds advisory live Unicode code-point length, UTF-8 byte limit and confirmation-match guidance. Fifteen characters is a recommendation, not a new requirement or strength guarantee. Server-side six-character minimum, 72-byte limit, current-password verification, matching/different password checks, hashing, CSRF and session handling are unchanged. No password values are logged or stored by the script. Hidden username autocomplete hint may assist password managers; browser prompts remain browser-controlled.
- Test after pull: PHP lint, light/dark profile, narrow widths, name/phone updates including invalid phone, Show/Hide, short/long Unicode password guidance, mismatch, wrong current password, successful password change and subsequent login. Use demo credentials only and never include passwords in screenshots. No shared files or database changes.

### Profile live guidance QA and indicator correction — 11 December 2026

- Local pull through `0aef43d`: all ten student PHP files passed syntax checks. Light-mode profile layout, contact fields, academic cards and masked password controls displayed as intended.
- Safari live checks passed: 3 characters showed the below-minimum message; 15 characters showed the recommended-length message; matching confirmation showed success; deleting one confirmation character immediately showed the mismatch error. No password change was submitted during these checks.
- Safari exposed a native meter presentation defect: the fill remained short at the recommended length and was green even below the minimum. Replaced the native meter with a student-scoped CSS track and explicit percentage fill (min(length, 15) / 15 × 100), accessible meter semantics and live text. Red indicates below minimum or an invalid byte limit; amber indicates 6–14 valid characters; green indicates 15+ valid characters. Dark mode has lighter semantic accents. These colours communicate length/validity guidance, not password strength. The 72-byte limit and existing server validation are unchanged.
- Simplified phone help and validation wording to match the existing rule: 7–15 digits, or + followed by 7–14 digits; optional blank remains allowed. No phone policy or database change.
- Safari desktop Light mode retest passed at 3 (20%, red), 10 (approximately 67%, amber) and 15 (100%, green) characters; all three length messages and live confirmation mismatch rendered correctly. The previous appearance persisted on an old page but was corrected after opening a fresh profile URL and reloading, suggesting stale browser content; the precise caching cause was not independently established. All ten student PHP files passed syntax checks after pulling `40c959a`. No actual password change was needed. Dark-mode retest also passed (see below). Other browsers, keyboard/accessibility checks and final security QA remain pending. No shared files changed.

### Dark mode profile verification — 11 December 2026

- Desktop Safari screenshots confirmed 3 characters with a red 20% fill, 10 characters with an amber approximately 67% fill, and 15 characters with a green 100% fill. The corresponding length messages and confirmation mismatch warning remained visible against the navy/slate surfaces. Password fields remained masked.
- Input borders, focus styling and security-tip layout were visually distinguishable. This is a visual check, not a measured contrast or accessibility certification. No actual password change was required for this test.
- Both desktop themes now pass the representative length-indicator visual checks. Continue with responsive layout checks (phone and tablet), keyboard navigation, measured contrast, and final functional/security edge cases before handover.

## Desktop final QA — 11 December 2026

- Scope decision: retain existing basic responsiveness; defer advanced mobile/tablet layout refinements and full responsive QA until after the college demonstration. Initial Safari 390 × 844 dark-mode inspection showed wrapped navigation, tall stacked dashboard metrics and narrow recent-feedback table with status/actions outside the visible region. Proposed future changes: balanced mobile navigation, compact metrics where readable and mobile feedback cards. Preserve desktop appearance and functionality. The desktop functional/security, performance and accessibility checks are not deferred.
- Local branch synchronized with `9dee966`; app and database Docker services were running. Two untracked macOS `.DS_Store` files were observed; do not stage them. 
- Unauthenticated GET redirect check passed for all eight endpoints: `dashboard.php`, `catalog.php`, `my_feedback.php`, `profile.php`, `feedback_submit.php`, `feedback_detail.php`, `receipt.php`, `download_feedback.php`. Each returned HTTP 302 with redirect to `/auth/login.php?error=login_required`. The curl command discarded response bodies and used no record IDs; this verifies redirect behavior, not response-body privacy, authenticated role/ownership checks or POST security. Continue with duplicate feedback, eligibility, role/ownership and validation checks.

### Duplicate feedback protection — desktop QA

- Baseline database query showed two feedback records: feedback #2 for assignment #1 (BCAC501, PHP with MySQL), and feedback #1 for assignment #6 (DEMO506, Cyber Security).
- Authenticated Safari GET to `feedback_submit.php?assignment_id=1` redirected to My Feedback and displayed the existing-submission message. Subsequent read-only SQL returned two total feedback rows, no duplicate student/assignment groups, and a composite unique index `uniq_feedback` on `(student_id, assignment_id)` with `Non_unique = 0` for both columns.
- Authenticated Safari console POST with an empty body to the same assignment returned `redirected: true`, final URL `/student/my_feedback.php`, and `duplicateBlocked: true`. Source review confirmed early existing-submission checks before POST processing, a repeated check within the transaction, and duplicate handling after rollback. Pass for the tested GET/empty POST and verified database uniqueness; a full valid-payload replay or concurrent requests were not exercised. The post-POST database count was not independently rechecked.
- Two Safari source-map loading errors appeared in the console; investigate during desktop technical QA. The duplicate request itself completed as expected. No application code or database schema changes made for this QA step.

### Course eligibility enforcement — desktop QA

- Authenticated test student: BCA, Semester 5, Section A. Safari GET and empty-body POST requests to `feedback_submit.php` for assignment #7 (Section B), #8 (Semester 3), #9 (Semester 4), and #10 (Semester 6) all returned HTTP 403 and the expected eligibility error. Eight of eight checks passed.
- The original local database contained only BCA courses and two BCA students. A temporary BBA course `QADEPT001` (Semester 5, Section A; assignment #16) isolated the department restriction. Both authenticated GET and empty-body POST returned HTTP 403 with the expected eligibility error. Ten of ten checks passed across department, semester and section. Full valid-payload POSTs were not exercised.
- The temporary assignment and course were removed with targeted SQL and a guard against deleting an assignment with feedback. The resulting database counts were 10 courses, 10 assignments, 2 feedback rows and 0 temporary courses. This also reconfirmed the total feedback count after the duplicate POST and eligibility checks. No schema or application code changes were made; the auto-increment sequence was not reset.
- Expected HTTP 403 console entries are evidence of the access denial, not application defects. Separate source-map loading errors remain for desktop technical QA. Next: authenticated record ownership, role restrictions, input validation, and receipt access checks.

### Student data privacy and receipt access — desktop QA (12 December 2026)

- Local database showed two feedback records (#1 and #2), both owned by student #1. Student #2 had no submissions and was initially unverified. Temporarily verified this local test account for the ownership tests and used a separate Safari Private Window. No credentials recorded.
- Student #2 (BCA, Semester 5, Section B) successfully logged in. Dashboard displayed zero submissions, zero pending/reviewed/resolved counts and 0 of 1 eligible assignments completed. My Feedback showed zero records and its empty state in dark mode.
- Authenticated GET requests as student #2 to `feedback_detail.php?id=1`, `id=2`, and `id=999999` all returned HTTP 404 and `Feedback not found.` (3/3). The same response was observed for existing records owned by another student and a nonexistent ID.
- Authenticated GET requests as student #2 to `receipt.php` and `download_feedback.php` for the same three IDs all returned HTTP 404, the expected error message, and no Content-Disposition header (6/6). The printable HTML receipt (browser Save as PDF) and TXT download passed the tested ownership restrictions.
- Restored student #2 to `is_verified = 0`; subsequent database query confirmed original verification status and two total feedback rows. Logout/session disposal was instructed separately; the SQL output does not independently verify session termination. No application code or schema changes made. Tests cover the observed student-to-student access cases, not all authenticated role restrictions or response-body disclosure possibilities.
- Next: server-side input validation with an eligible unsubmitted assignment, authenticated role checks, source-map errors, desktop accessibility/performance and final visual review. Advanced mobile adjustments remain deferred.

### Server-side input validation — desktop QA (12 December 2026)

- Authenticated test student #1 opened the eligible, unsubmitted Database Management assignment #2 (DEMO502). Safari console sent POST requests using the form fields and session token, with one invalid input per test.
- Five checks passed: missing rating, rating of 6, empty comment, 4,001-byte ASCII comment, and invalid CSRF token. Each response returned HTTP 200 without redirect and contained the expected validation message.
- A subsequent read-only SQL query confirmed two total feedback records and zero feedback records for student #1 / assignment #2. No test submission was stored. No application code or schema changes made.
- All six planned core security categories passed the observed scenarios. This is not a comprehensive security assessment; authenticated role restrictions, additional boundary cases and concurrent requests remain outside the completed checks. Continue with role testing, source-map diagnostics, desktop accessibility/performance and final UI review before handover. Advanced mobile polish remains deferred.

### Authenticated student role restrictions — desktop QA (12 December 2026)

- While logged in as test student #1, Safari console GET requests to `admin/dashboard.php` and `teacher/dashboard.php` both redirected to `student/dashboard.php?error=access_denied`; both checks reported `redirected: true` and `blocked: true` (2/2 passed).
- These checks cover student access to the existing restricted dashboard entry points on this branch. Teacher/admin access to student pages, other privileged routes, and full cross-role integration must be tested after the remaining portals are implemented. No application code or database changes made for this test.
- Safari still reported three source-map loading errors on the survey page; investigate their exact asset URLs during desktop technical QA. Desktop accessibility, performance and visual review remain pending; advanced mobile adjustments are deferred.

### Bootstrap source-map diagnostics — desktop QA (12 December 2026)

- Expanded Safari console errors on the survey page: HTTP 404 for `/assets/js/bootstrap.bundle.min.js.map` (twice) and `/assets/css/bootstrap.min.css.map` (once). Repository inspection confirmed both shared minified assets identify Bootstrap v5.3.8, reference these maps, and have no corresponding map files in their asset directories.
- Source maps support debugging and are not required for normal CSS/JS execution. The missing maps explain the observed console messages, but runtime asset HTTP status should be verified separately. Do not suppress console diagnostics as a substitute for resolution.
- Shared Bootstrap files explicitly say not to modify them, and Part 2 is scoped to `student/`. Proposed team-coordinated fix: add matching official Bootstrap 5.3.8 source maps after verifying they correspond to the vendored build, without modifying the existing minified CSS/JS or adding runtime CDN dependencies. Recheck Safari console after reload. No shared asset changes made; fix remains pending team coordination. Desktop accessibility, performance and final visual QA continue independently.

- Local HTTP verification (12 December 2026): `bootstrap.min.css` and `bootstrap.bundle.min.js` both returned HTTP 200; their corresponding `.map` URLs both returned HTTP 404. This confirms availability of the runtime assets and absence of the debugging resources, not a comprehensive runtime functionality test. Permanent source-map addition remains pending coordination with the Part 1 owner; no shared assets changed. Continue desktop accessibility checks independently.

### Desktop keyboard accessibility and rating contrast — QA (12 December 2026)

- Manual Safari checks: dark-mode dashboard keyboard focus and automatic scrolling to the Cyber Security View details link; Return opened the correct feedback detail. Light-mode focus visible on brand link, account dropdown and Back to My Feedback. Survey keyboard selection moved from rating 1 to 3 with progress remaining 1 of 12 answered; no feedback submission requested.
- Calculated text contrast from student palette (light/dark): main text 17.85/13.35, secondary text 7.58/5.71, selected rating text 5.49/6.38, white on primary blue 5.17/5.17, focus outline against card 6.70/8.11. Safari computed styles confirmed light-mode unselected text/background/border and selected text/background/border matched source values. Dark-mode values calculated from CSS, not yet runtime verified.
- Unselected rating boundary contrast was 1.23:1 light and 1.41:1 dark against the card. Improved only the rating-option border via a student-local token: light #64748b (4.76:1 against white), dark #94a3b8 (5.71:1 against #1e293b). Hover, selected and focus styles unchanged. Reuses existing profile input border colours; no shared assets, PHP, schema, layouts or mobile-specific rules changed.
- Recheck computed border colours and keyboard selection/focus after pulling the change in both themes. This is a targeted contrast review, not full WCAG conformance; survey labels/assistive technology and remaining states may need further testing. Performance and final visual QA remain pending.

### Student stylesheet cache versioning — QA (12 December 2026)

- Local Git and HTTP checks confirmed updated `portal.css` contained both rating border tokens. Safari initially rendered stale CSS. After a temporary cache-busting URL, settled computed border colours matched #94a3b8 (dark) and #64748b (light). The first immediate dark reading retained the previous value, consistent with transition timing. A normal reload restored the old light border (#e2e8f0), so normal navigation was not yet verified.
- `_navigation.php` now appends a SHA-256 content version to `portal.css` when readable; the URL remains stable until file contents change. The versioned link is used by the six main student pages. No shared assets, database, design, receipt assets or mobile rules modified. Local PHP lint and ordinary reload/navigation verification in both themes are still pending. Recheck rating selection and progress after update. This does not resolve shared Bootstrap source-map warnings or establish full accessibility conformance.


### Student comment character limit — 12 December 2026

- Replaced the former 4,000-byte restriction with a 4,000 Unicode code-point limit. PHP and JavaScript normalize line endings to LF and trim matching whitespace before counting. A combining sequence or multi-code-point emoji may count as more than one character. Invalid UTF-8 is rejected on the server. Removed the native UTF-16 maxlength to avoid prematurely limiting supplementary characters; JavaScript provides live validation and PHP remains authoritative even without JavaScript.
- Local schema inspection confirmed `feedback_answers.answer_text` is `TEXT` with `utf8mb4_0900_ai_ci` collation; 4,000 code points require at most 16,000 bytes. No shared schema, authentication, or other role files changed. Survey script URL now includes a content version to avoid stale byte-counter code.
- Isolated counting expressions checked for ASCII, Bengali, supplementary emoji, line endings, blank whitespace and oversized input; invalid UTF-8 rejected by PHP counting expression. Local Docker/browser and submission regression results are recorded in the final QA section below. The prior 4,001-byte ASCII QA record above is historical; use the new error message for future tests. Recheck long-comment receipt pagination separately.

## Final desktop QA and source review — 12 December 2026

Evidence: local Docker terminal and Safari screenshots supplied by the developer; read-only GitHub source inspection at `adc6f28`.

| Check | Observed result |
| --- | --- |
| Git state before documentation update | Local branch and origin tracking ref at `adc6f28`; clean working tree; `git diff --check` emitted no issues for the working tree |
| PHP lint after latest code updates | All ten student PHP files reported no syntax errors |
| Rating border CSS | Normal browser reload with content-versioned CSS reported light rgb(100, 116, 139) and dark rgb(148, 163, 184) |
| Desktop visual review | Overview, catalog, survey, history, details and profile viewed in Light and Dark modes; sample receipt preview checked |
| Password wording (`9dc3c01`) | Updated nontechnical instructions visible in Safari; existing six-character minimum and 72-byte backend cap retained; no password change needed for wording check |
| Comment wording and counter (`adc6f28`) | 4,000 characters shown; Hello = 5, বাংলা = 5, 😀 = 1 Unicode code point |
| Browser limit | ASCII 3,999 and 4,000 valid; 4,001 invalid |
| Server limit | Authenticated POST with 3,999 and 4,000 repeated single-code-point emoji did not trigger the length error; 4,001 did. Ratings deliberately omitted, so every request remained invalid overall |
| Negative-test database count | Two feedback records remained after the above invalid requests |
| Valid submission and retrieval | Database Management (DEMO502) submitted via normal form, success alert shown, average 3.00/5, third history entry; English, Bengali and emoji visibly preserved in read-only detail |
| Dashboard regression | Both desktop themes showed 3 submitted, 3 pending, 0 reviewed, 0 resolved, 3 of 6 completed (50%) and 3 remaining |
| Source review | Prepared statements, output escaping, POST CSRF checks, course eligibility, uniqueness/transaction guards, feedback ownership checks, password hashing and Unicode length validation observed; no obvious blocker in reviewed paths |

Representative Safari performance observations on localhost: Overview 26 and 41 ms, catalog 25 and 47 ms, survey 26 and 44 ms, history 27 and 44 ms, profile 28 and 41 ms, receipt preview 19 and 26 ms; feedback details 28, 117 and 189 ms (full page load per Navigation Timing). These are individual local observations with potentially different cache conditions, not a controlled benchmark or production latency guarantee.

The successful Unicode submission used a short comment, not a full 4,000-code-point comment. Long receipt pagination and exact maximum-length persistence are still unverified. Shared authentication uses session role checks; live revocation/revalidation across all student routes requires coordination. Static review and selected negative tests do not establish absence of vulnerabilities. Bootstrap source-map 404s remain documented; runtime assets returned 200. No shared files, database schema, other roles or executable files are modified by this documentation update.
