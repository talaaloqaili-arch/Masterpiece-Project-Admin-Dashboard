# SkillBridge — Technical Documentation

> *I teach what I know, and I learn what I need.*

## 1. Project overview

SkillBridge is a skill-exchange learning platform for university students. A student who knows PHP and wants to learn UI/UX can find a student who knows UI/UX and wants to learn PHP, and the two of them can run a structured exchange together.

**What students can do**

- Register and sign in
- Build a profile with a photo and bio
- List the skills they know (with a proficiency level) and the skills they want to learn
- Publish weekly availability
- Publish **offer** and **request** listings
- Discover listings and complementary students (two-way matches)
- Send exchange requests, which the listing owner can accept or decline
- Schedule sessions with meeting links and notes
- Message their partner privately inside each exchange
- Complete the exchange and review each other (1–5 stars)
- Receive notifications
- Generate AI learning roadmaps

**What administrators can do**

- View platform statistics
- Moderate users, categories, skills, listings, exchanges and reports
- Change platform settings

The application started as a static HTML/vanilla-JS prototype with a small Node server; skills and requests were stored only in `localStorage`. It is now a full **Laravel 12** application, with every page backed by a real database. The original visual identity was carried over unchanged: the yellow `--y` brand colour, Plus Jakarta Sans, the bridge illustrations, light/dark themes and the copy. The original source is preserved in `legacy-static/`.

---

## 2. Folder structure

```
SkillBridge_masterb/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/             Dashboard, User, Category, Skill, Listing, Exchange, Report, Settings
│   │   │   ├── Auth/              LoginController, RegisterController
│   │   │   ├── PageController     Landing, About, How it works, AI assistant
│   │   │   ├── ExploreController  Explore Skills, Browse Listings, Listing detail
│   │   │   ├── DashboardController, ProfileController, UserSkillController,
│   │   │   ├── AvailabilityController, ListingController, StudentController,
│   │   │   ├── ExchangeController, SessionController, MessageController,
│   │   │   ├── ReviewController, NotificationController, RoadmapController,
│   │   │   └── AccountController, ReportController
│   │   ├── Middleware/            CheckRole (role:admin|student), EnsureAccountIsActive (active)
│   │   └── Requests/              Form Requests (+ Admin/)
│   ├── Models/                    13 Eloquent models (one per table)
│   ├── Notifications/             SkillBridgeNotification base + 5 notifications
│   │   └── Channels/UserDatabaseChannel.php
│   ├── Policies/                  Ownership & participant rules
│   ├── Providers/AppServiceProvider.php
│   └── Services/
│       ├── ExchangeService.php    Exchange workflow business rules
│       ├── MatchService.php       Complementary-student matching
│       ├── PlatformSettings.php   Database-backed platform settings service
│       └── Ai/                    RoadmapGenerator interface, Template + Ollama providers, RoadmapService
├── bootstrap/app.php              Routing, middleware aliases
├── config/services.php            ai.roadmap_driver + ollama.*
├── database/
│   ├── migrations/                13 migrations, in foreign-key order
│   ├── factories/                 User, Category, Skill, SkillListing, Exchange
│   └── seeders/                   CatalogSeeder, UserSeeder, DemoActivitySeeder
├── public/
│   ├── css/style.css              ORIGINAL design system (unchanged)
│   ├── css/skillbridge.css        Dashboard / forms / feedback components
│   ├── js/skillbridge.js          Theme, menus, confirm dialogs, loading states
│   └── js/ollamaService.js        Original browser Ollama client (AI assistant page)
├── resources/views/
│   ├── layouts/                   app (public), dashboard (student + admin)
│   ├── partials/                  head, header, footer, sidebars, flash, pagination, report form
│   ├── components/                avatar, badge, empty, error, listing-card, skill-select, stars, stat
│   ├── pages/  auth/  explore/
│   ├── dashboard/                 All student pages
│   └── admin/                     All admin pages
├── routes/web.php                 All named routes
├── tests/Feature/                 44 feature tests
├── legacy-static/                 Original HTML/JS/Node prototype (reference only, not served)
└── SKILLBRIDGE_DOCUMENTATION.md
```

---

## 3. Technologies used

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+ (tested on 8.5), **Laravel 12** |
| Database | **MySQL / MariaDB** (XAMPP); SQLite in-memory for tests |
| Views | Blade templates + anonymous Blade components |
| Styling | The original `style.css` + `skillbridge.css`, Plus Jakarta Sans, Font Awesome 6 |
| JavaScript | Vanilla JS (no build step, no npm required) |
| Auth | Laravel session guard (custom lightweight controllers, no extra packages) |
| AI | Pluggable `RoadmapGenerator`: built-in template, or local **Ollama** |
| Tests | PHPUnit 11 feature tests |

No Composer packages were added beyond the standard Laravel 12 skeleton.

---

## 4. Database schema (13 domain tables)

Every table has `id` (bigint, PK) and `created_at` / `updated_at` timestamps.

| Table | Columns | Keys and constraints |
|---|---|---|
| **users** | name, email, password, role, profile_photo?, bio?, is_active, email_verified_at?, google_id? | `email` UNIQUE; `role` index. `google_id` supports existing Google sign-in. |
| **categories** | name, description? | Slug is computed in Eloquent, not stored. |
| **skills** | category_id, name, description? | FK category → **RESTRICT**; slug is computed in Eloquent. |
| **user_skill_listings** | user_id, skill_id, proficiency_level?, title, description?, listing_type, status, day_of_week, start_time, end_time, timezone? | Replaces `user_skills`, `user_availabilities`, and `skill_listings`; indexes (user_id, skill_id), (listing_type, status). |
| **exchanges** | listing_id, requester_id, recipient_id, offered_skill_id, message?, status, started_at?, completed_at? | FKs listing/requester/recipient → CASCADE; offered_skill → RESTRICT. |
| **exchange_sessions** | exchange_id, skill_id, teacher_id?, learner_id?, requested_by_id?, scheduled_at, duration_minutes, status, meeting_link?, notes? | Status: pending, accepted, rejected, cancelled, completed; historical scheduled rows migrate to accepted. Exchange → CASCADE; skill → RESTRICT; participant/requester → SET NULL. |
| **exchange_session_admin_actions** | exchange_session_id, admin_id?, from_status, to_status, reason | Admin status changes require a reason and are retained for audit; session → CASCADE, admin → SET NULL. |
| **messages** | exchange_id, sender_id, message, read_at? | FKs → CASCADE; index (exchange_id, created_at). |
| **reviews** | exchange_id, reviewer_id, reviewee_id, rating `int`, comment? | Rating validated 1–5; **UNIQUE (exchange_id, reviewer_id, reviewee_id)**. |
| **reports** | reporter_id, reportable_type, reportable_id, reason, description?, status | FK reporter → CASCADE; polymorphic index. |
| **ai_roadmaps** | user_id, skill_id, title, description?, steps `json` | FKs → CASCADE. |
| **notifications** | user_id, type, data `json`?, read_at? | FK user → CASCADE; index (user_id, read_at). |
| **credit_system** | user_id, exchange_session_id?, entry_kind, amount?, type?, description?, status, reviewed_by?, review_note?, reviewed_at? | Requests and ledger entries share this table; session/reviewer → SET NULL. |
| **payments** | payer_id, receiver_id, exchange_session_id?, amount `decimal(10,2)`, currency, payment_method?, payment_provider?, transaction_id?, status, paid_at?, description?, metadata `json`? | `transaction_id` UNIQUE; payer/receiver → RESTRICT; session → SET NULL; requested payer/receiver/session/status indexes. |

`?` = nullable.

**Design decisions**

- `listing_type` distinguishes offers and requests; `proficiency_level = 'learning'` marks a learning request. Each listing stores its own weekly availability, and the availability screen links to listing editing.
- Validated exchange statuses are `pending`, `active`, `completed`, and `cancelled`; the decline action records `cancelled`.
- `credit_system.entry_kind` distinguishes requests from transactions. Existing credit models remain as compatibility wrappers over this table.
- Category and skill slugs are computed from names and are not database columns.
- Categories and skills still in use are protected by `RESTRICT`; deleting users cascades to their data. Listing deletion is blocked when exchange history exists.
- Platform settings are stored as typed JSON values in the `settings` MySQL key/value table. `SettingsSeeder` imports the existing `platform_settings` row when present.
- Sessions/cache use the file driver and queues are synchronous; domain tables plus Laravel's `migrations` table are used.

---

## 5. Database relationships

```
Category 1─* Skill 1─* UserSkillListing *─1 User
                              │
                              1─* Exchange *─1 User (requester_id)
                                      │     *─1 User (recipient_id)
                                      │     *─1 Skill (offered_skill_id)
                                      ├─* ExchangeSession *─1 Skill
                                      │         └─* Payment
                                      ├─* Message *─1 User (sender_id)
                                      └─* Review *─1 User (reviewer_id/reviewee_id)
User 1─* AiRoadmap · Notification · CreditSystem · Payment (payer/receiver)
User 1─* Report (reporter_id)
Report *─1 reportable  (morphTo: user | listing | message | review)
```

Polymorphic aliases are enforced with `Relation::enforceMorphMap` in `AppServiceProvider`, so `reports.reportable_type` stores short names (`user`, `listing`, `message`, `review`) instead of class names.

---

## 6. Models

| Model | Key relationships and helpers |
|---|---|
| `User` | `userSkillListings()`, `knownSkills()`, `wantedSkills()`, `listings()`, requester/recipient, review, report, roadmap, notification, credit, and payer/receiver payment relationships. `role` and `is_active` are **not** mass-assignable. |
| `Category` | `skills()`, `listings()` hasManyThrough; computed slug; `icon()` |
| `Skill` | `category()`, `userSkillListings()`, `users()`, `roadmaps()`; computed slug |
| `UserSkillListing` | `user()`, `skill()`, `exchanges()`, `reports()`; listing and schedule helpers |
| `SkillListing` / `UserSkill` | Compatibility model names backed by `user_skill_listings` |
| `CreditSystem` | `user()`, `session()`, `reviewer()`; request/transaction compatibility models share this table |
| `Payment` | `payer()`, `receiver()`, `exchangeSession()` |
| `Exchange` | `listing()`/`userSkillListing()`, participants, `sessions()`/`exchangeSessions()`, messages, reviews |
| `ExchangeSession` | `exchange()`, `skill()`, `payments()`, credit relationships |
| `Message` | `exchange()`, `sender()`, `reports()` |
| `Review` | `exchange()`, `reviewer()`, `reviewee()`, `reports()` |
| `Report` | `reporter()`, `reportable()` morphTo |
| `AiRoadmap` | `user()`, `skill()`; `steps` cast to array; `orderedSteps()` |
| `Notification` | `user()`; `data` cast to array; `isUnread()` |

Lazy loading is disabled outside production (`Model::preventLazyLoading`), which forces explicit eager loading and avoids N+1 queries.

---

## 7. Controllers and services

**Controllers stay thin.** Workflow rules live in services:

- **`ExchangeService`**
  - `request()`: rejects your own listing, inactive listings and duplicate open requests; creates the exchange in a transaction; notifies the owner.
  - `accept()`, `reject()`, `complete()`, `cancel()`: status guards; `complete()` and `cancel()` also update sessions inside a transaction.
  - `requestSession()`, `updateSession()`, `acceptSession()`, `rejectSession()`, `cancelSession()`, `completeSession()`, `adminUpdateSession()`.
  - Session requests validate the provider's active skill offers, charge one learning credit, and prevent accepted-session overlaps for either participant.
  - `review()`: only on completed exchanges; prevents duplicates.
- **`MatchService`**: recommended listings (they teach what I want), scored higher for two-way matches; complementary student IDs.
- **`PlatformSettings`**: reads and writes platform settings through the `Setting` model.
- **`Ai\RoadmapService`**: calls the bound `RoadmapGenerator` and falls back to `TemplateRoadmapGenerator` on any provider error.

| Controller | Responsibility |
|---|---|
| `PageController` | Landing (live stats, popular listings), About, How it works (FAQ), AI assistant |
| `ExploreController` | Explore Skills (catalog by category), Browse Listings (search + category/skill/type filters, pagination), Listing detail + request form |
| `Auth\RegisterController` / `LoginController` | Registration (always creates `student`), login with rate limiting (5 attempts/min), logout |
| `DashboardController` | Overview stats, upcoming sessions, pending requests, recommendations, notifications |
| `User\SessionController` | Participant-only session requests, decisions, cancellation, completion, and private session history |
| `Admin\SessionController` | Session moderation; every status change requires a reason and creates an audit record |
| `ProfileController` | Name, bio, photo upload/removal |
| `UserSkillController` | My Skills / Skills I Want to Learn (add, change level, remove) |
| `AvailabilityController` | Weekly availability derived from merged listing rows; edits link to listing forms |
| `ListingController` | My Skill Listings CRUD + activate/deactivate + active-listing limit |
| `StudentController` | Explore Students (search, category, two-way matches) + profile page |
| `ExchangeController` | Requests (in/out), Active + history, detail, request/accept/reject/complete/cancel |
| `SessionController` | Sessions overview, schedule, edit, cancel, mark done |
| `MessageController` | Inbox + thread (marks messages read), send |
| `ReviewController` | Reviews received/written/pending, publish review |
| `NotificationController` | List, open (marks read, follows only internal URLs), mark all read, delete |
| `RoadmapController` | List, generate, view, delete AI roadmaps |
| `AccountController` | Change e-mail, change password, delete account |
| `ReportController` | Report a user, listing, message or review |
| `Admin\*` | Statistics, users (role/suspend/delete), categories & skills CRUD (restricted delete), listings (toggle/delete), exchanges (view/override status), reports (resolve + optional suspension), platform settings |

---

## 8. Routes

All routes are named. Run `php artisan route:list` for the full list.

| Group | Middleware | Examples |
|---|---|---|
| Public | — | `home` `/`, `about`, `how`, `assistant`, `explore.skills` `/explore`, `listings.browse` `/listings`, `listings.show` `/listings/{listing}` |
| Guest | `guest` | `login`, `register` (POST throttled 10/min) |
| Signed-in (both roles) | `auth, active` | `dashboard`, `settings.*`, `notifications.*`, `exchanges.show`, `reports.store`, `logout` |
| Student | `auth, active, role:student` | `profile.*`, `my-skills.*`, `availability.*`, `listings.mine/create/store/edit/update/toggle/destroy`, `students.*`, `exchanges.store/requests/active/accept/reject/complete/cancel`, `sessions.*`, `messages.*`, `reviews.*`, `roadmaps.*` |
| Admin | `auth, active, role:admin`, prefix `/admin`, name `admin.` | `admin.dashboard`, `admin.users.*`, `admin.categories.*`, `admin.skills.*`, `admin.listings.*`, `admin.exchanges.*`, `admin.reports.*`, `admin.settings.*` |

### Admin REST API

The admin dashboard uses same-origin Fetch requests. Postman clients can call `POST /api/login` with an admin email and password to receive a Sanctum bearer token, then send `Authorization: Bearer <token>` on protected requests. `POST /api/logout` revokes the current token. All other API routes require an authenticated, active admin and return JSON errors.

| Resource | Endpoints | Behavior |
|---|---|---|
| Users, categories, skills | `GET/POST /api/{users,categories,skills}`, `GET/PUT/PATCH/DELETE /api/{resource}/{id}` | CRUD with validation, pagination/search, and protected deletes where records are in use |
| Listings | `GET /api/listings`, `GET /api/listings/{id}`, `PATCH /api/listings/{id}`, `DELETE /api/listings/{id}` | Search/filter, inspect, moderate status, or delete |
| Exchanges | `GET /api/exchanges`, `GET /api/exchanges/{id}`, `PATCH /api/exchanges/{id}` | Review workflow and override status; responses expose message counts, never private message contents |
| Reports | `GET /api/reports`, `GET /api/reports/{id}`, `PATCH /api/reports/{id}` | Review status and optionally suspend the content owner |
| Credit requests | `GET /api/credit-requests`, `GET /api/credit-requests/{id}`, `PATCH /api/credit-requests/{id}` | Approve/reject through `CreditService`, preserving credit ledger rules |
| Settings and dashboard | `GET/PUT /api/settings`, `GET /api/dashboard` | Read/update platform settings and fetch dashboard summaries |

API resource route names use the `api.` prefix to avoid collisions with web route names.

---

## 9. Authentication and authorization

1. **Registration** (`POST /register`)
   - `RegisterRequest` validates the fields: unique e-mail; password of at least 8 characters with letters and numbers, confirmed; optional teach/learn skills, which must be different.
   - The user is created inside a transaction with `role = student`. Any submitted `role` field is ignored because `role` is not fillable.
   - The password is hashed with bcrypt by the model's `hashed` cast.
   - The initial skills are attached, the user is logged in and the session is regenerated.
   - Admins can close registration in Platform Settings.
2. **Login** (`POST /login`)
   - `Auth::attempt` with a rate limiter keyed by e-mail and IP (5 attempts per minute).
   - Suspended accounts are rejected.
   - The session is regenerated, then the user is redirected to `/admin` or `/dashboard`.
3. **Google sign-in** (`GET /auth/google/redirect`, `GET /auth/google/callback`)
   - Configure `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` in `.env`; register the callback URL in Google Cloud OAuth settings.
   - Only Google accounts with verified e-mail addresses are accepted. Existing accounts are linked by verified e-mail; new accounts are students and receive the normal signup credit, only while registration is open.
4. **Logout**: the session is invalidated and the CSRF token regenerated.
5. **Middleware**
   - `auth` redirects guests to `/login`.
   - `active` signs out users an admin has suspended.
   - `role:admin` / `role:student` return 403 for the wrong role.
6. **Policies** (auto-discovered):
   - `SkillListingPolicy`: owner edits; owner or admin deletes; `requestExchange` only for a student who doesn't own the listing, and only while it is active.
   - `ExchangePolicy`:
     - `view`: participant or admin.
     - `respond`: recipient only, while pending.
     - `complete`, `cancel`, `schedule`, `message`, `review`: participants only, with status checks.
   - `ExchangeSessionPolicy`: participants of an active exchange.
   - `UserSkillPolicy`, `UserAvailabilityPolicy`, `AiRoadmapPolicy`, `NotificationPolicy`: owner only.
7. **Privacy**: admins see a moderation view of exchanges (participants, sessions, *message count*) but cannot read private message contents. The only exception is a message that has been reported.

**Other security measures**

- CSRF tokens on every form (a request without one returns 419).
- Server-side validation on every input.
- Eloquent parameter binding throughout; no raw SQL with user input.
- Blade `{{ }}` escaping for all output (XSS).
- Uploads must be real JPG/PNG/WebP images, max 2 MB, and are stored under random file names.
- Meeting links must use `http`/`https`, which blocks `javascript:` URLs.
- Notification redirects only follow internal URLs.
- Throttling on login, registration, exchange requests, messages, reports and roadmap generation.

---

## 10. Main feature workflows

**Skill exchange**

1. A student finds a listing (Browse Listings, Explore Skills, Recommended, or Explore Students).
2. On the listing page they choose a skill to offer in return and write a message, then **Send request**. This creates an exchange with `status = pending`, and the owner gets an `ExchangeRequested` notification.
3. The owner opens **Exchange Requests** and chooses **Accept** (status becomes `active` and `started_at` is set) or **Decline** (`rejected`). The requester gets `ExchangeResponded`.
4. The learner requests a session by choosing an active skill offer from the other student, a date and duration, and optionally adding a message. One learning credit is charged and the request starts as `pending`; the provider gets a `SessionScheduled` notification.
5. The provider can accept or reject a pending request. Rejection, learner withdrawal, and cancellation refund the credit. Accepted sessions cannot overlap either participant's other accepted sessions; either participant can cancel before the session starts or mark it completed once it has started.
6. Each participant sees their upcoming and past sessions. Session routes and exchange details are restricted to exchange participants. Admins can review and transition sessions, with a required reason and an audit record for each action.
7. The participants chat in **Messages**. Each message sends a `NewMessage` notification, and opening a thread marks it as read.
8. Either participant can **mark the exchange completed** (`completed_at` is set, past accepted sessions are marked completed, and pending session requests are cancelled/refunded) or **cancel** it (pending and accepted sessions are cancelled/refunded). The other participant gets `ExchangeStatusChanged`.
9. After completion, each participant can leave **one review** (1–5 stars plus a comment). Duplicates are blocked both by the service and by the unique index.

**Listings:** create an offer or request, edit it, activate/deactivate it, delete it (blocked while exchanges are open). Admins can cap the number of active listings per student.

**AI learning roadmaps**

- A roadmap is generated from a skill, current level, number of weeks and an optional goal.
- Steps are stored in `ai_roadmaps.steps` as an ordered JSON array: `{order, title, description, duration, resources[]}`.
- The provider is chosen with `AI_ROADMAP_DRIVER`:
  - `template` (default, offline and deterministic)
  - `ollama` (local model via `OLLAMA_URL` / `OLLAMA_MODEL`)
- Any provider error falls back to the template.
- **To add another provider** (for example Claude or OpenAI): implement `App\Services\Ai\RoadmapGenerator` and bind it in `AppServiceProvider::register()`.

**AI assistant page** (`/assistant`): the original browser chat with local Ollama, kept as it was.

**Notifications:** delivered by `UserDatabaseChannel` into the custom `notifications` table, shown as a bell counter, a sidebar badge, the dashboard panel and the Notifications page.

**Reports:** users can report a user, listing, message or review. Admins resolve or dismiss reports and can optionally suspend the owner of the reported content.

**UI feedback**

- Flash success and error messages
- Per-field validation errors with an error summary
- Loading spinners on submit buttons
- Confirmation dialogs (`data-confirm`) for destructive and important actions
- Empty states on every list
- Responsive layout: the sidebar becomes a drawer below 900px
- Light/dark theme toggle

---

## 11. Installation

Requirements:

- PHP 8.2+ with the `pdo_mysql`, `mbstring`, `openssl` and `fileinfo` extensions (and `pdo_sqlite` for tests)
- Composer
- MySQL or MariaDB (XAMPP is fine)

```powershell
cd "C:\Users\Orange\Desktop\claude code\SkillBridge_masterb"
composer install
copy .env.example .env        # if .env does not exist yet
php artisan key:generate
```

## 12. Database configuration

Set the database connection in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=skillbridge
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync

AI_ROADMAP_DRIVER=template   # or "ollama"
OLLAMA_URL=http://127.0.0.1:11434
OLLAMA_MODEL=gemma:latest    # e.g. llama3.2:3b responds faster
OLLAMA_TIMEOUT=90
```

Create the database once, then migrate and seed:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -p -e "CREATE DATABASE IF NOT EXISTS skillbridge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan storage:link      # serves uploaded profile photos
```

Run `php artisan migrate` only after configuring the intended MySQL database. Do not use `migrate:fresh` on a database with data.

## 13. Running the project

```powershell
php artisan serve --port=8020
```

Open <http://127.0.0.1:8020>. Port 8000 was already used by another local project on this machine, so pick any free port.

Useful commands:

```powershell
php artisan route:list
php artisan test            # SQLite in-memory; does not connect to MySQL
```

---

## 14. Demo accounts

All demo accounts use the password **`Password123`**, stored as a bcrypt hash.

| Role | E-mail | Highlights |
|---|---|---|
| **Admin** | `admin@skillbridge.test` | Full admin dashboard, 1 pending report |
| Student | `maya@skillbridge.test` | Teaches Python/SQL, wants Figma; **active** exchange with Leo (sessions + messages), AI roadmap |
| Student | `leo@skillbridge.test` | Teaches Figma/Brand Identity; active exchange with Maya, unread message notification |
| Student | `dana@skillbridge.test` | Laravel/PHP; **pending request** from Noah to accept or decline |
| Student | `omar@skillbridge.test` | Pending request from Lina; **completed** exchange with Lina, with reviews |
| Student | `lina@skillbridge.test` | Languages; completed exchange with reviews |
| Student | `sara@skillbridge.test` | Completed exchange awaiting **her review** |
| Student | `noah@skillbridge.test` | Excel; sent a pending request to Dana |

The seed data covers:

- 6 categories and 21 skills
- 27 initial skill entries and 12 additional listings in `user_skill_listings`
- Each merged listing row stores one availability schedule
- 7 exchanges, covering every status
- 6 sessions, 4 messages, 3 reviews
- 1 report, 1 roadmap
- notifications

---

## 15. Verification

Schema and feature tests run with SQLite in-memory, not against a configured MySQL server. The database-schema test covers the 13 domain tables, merged/removed legacy tables, model relationships, payments, and foreign-key behavior. Run `php artisan test` for the current full suite.

## 16. Known limitations

- **No real-time updates.** New messages and notifications appear on the next page load (no WebSockets or polling).
- **No e-mail delivery.** Notifications are in-app only. E-mail verification and password-reset e-mails are not implemented (`MAIL_MAILER=log`).
- **No "remember me".** The schema's `users` table has no `remember_token` column.
- **Platform settings** are persisted in the `settings` key/value table and managed through the `PlatformSettings` service.
- **Wanted skills use `proficiency_level = learning`**, because the schema has no skill-type column (see §4).
- **Admin status overrides don't notify participants.** Changing an exchange's status from the admin panel sends no notification.
- **Times are not converted between time zones.** Session times are stored and shown in server time (`APP_TIMEZONE`, default UTC). Availability records its timezone as information only.
- **Local AI can be slow.** Large models (e.g. `qwen3:14b`, `gemma`) can take longer than the 90-second timeout on first load. The app then falls back to the template roadmap. Smaller models (e.g. `llama3.2:3b`) respond in seconds.
- **GD isn't needed at runtime.** The XAMPP PHP build has no GD extension. Uploads don't need it (validation uses `getimagesize`), and the tests use real PNG bytes instead of `UploadedFile::fake()->image()`.
- **`legacy-static/` is not served.** It is kept as a reference for the original prototype.
