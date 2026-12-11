# ZeroRiskInitiative

ZeroRiskInitiative is a school capstone project that connects a Unity safety education game with a Laravel web portal. Students can view their game results, teachers can monitor their classes, and administrators can manage accounts, blocks, and teacher assignments.

The website uses a construction yellow, charcoal, and warm white theme with dedicated administrator, teacher, and student workspaces.

Students, teachers, and administrators can switch dark mode on or off from the account dropdown. The browser remembers the selection; without a saved choice, the website follows the device's light/dark preference.

## Technology stack

- Laravel 12 and PHP 8.2+
- Blade, CSS, JavaScript, and Vite
- Firebase Authentication for accounts and verification
- Firebase Realtime Database for profiles, blocks, and class assignments
- Cloud Firestore for Unity game records
- SQLite or another Laravel-supported SQL database for sessions, cache, and queues

## Features

| Workspace | Features |
| --- | --- |
| Student | Home, About the Game, personal scoreboard, level leaderboards, account information, and block applications |
| Teacher | Student CSV import for assigned blocks, class overview, student rosters, individual results, level progress, leaderboards, application review, and student removal |
| Administrator | Pending student activations, teacher account creation, account deletion, block management, and teacher assignments |

Accounts support email verification, password recovery, and email/password updates. Administrator-created accounts require replacement of their temporary password.

The Unity game runs separately and saves results to Firebase. The student Download Game page has separate Windows and Android APK downloads with setup guidance for each platform. Update `download_url` (Windows) and `android_download_url` in `config/student_dashboard.php` when needed. Google Drive may still require confirmation or permission; the website cannot bypass those checks.

## Requirements

- PHP 8.2+, Composer, and Laravel's required PHP extensions
- Node.js 22.12+ and npm
- A configured SQL database with its PDO extension
- A Firebase project with Email/Password Authentication, Realtime Database, and Cloud Firestore enabled
- A private Firebase service account with Authentication, Realtime Database, and Firestore read permissions

## Local setup

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Configure Firebase and the SQL database in `.env` before continuing. Create the configured database; for SQLite, ensure `database/database.sqlite` exists. Retain the existing `.env` and application key when using an installation that is already configured.

```powershell
php artisan migrate
npm ci
npm run build
php artisan serve
```

Open the URL printed by Artisan. For frontend development, run `npm run dev` in another terminal. Under XAMPP and Apache, point the document root to the project's `public` directory.

### Firebase configuration

Store the service-account JSON at `storage/app/firebase/firebase-credentials.json`, or configure an absolute path to a private location outside the project.

```dotenv
FIREBASE_CREDENTIALS=storage/app/firebase/firebase-credentials.json
FIREBASE_DATABASE_URL=https://YOUR-DATABASE-INSTANCE.REGION.firebasedatabase.app
FIREBASE_PROJECT_ID=your-project-id
FIRESTORE_DATABASE_ID=(default)
FIREBASE_SESSION_MAX_AGE=43200
SESSION_ENCRYPT=true
```

Use the exact Realtime Database URL shown in Firebase Console; some instances use `firebaseio.com`. Configure authorized domains and verification/password-reset email templates in Firebase Authentication. Firebase's hosted action pages process the emailed links.

The Unity game and website must use the same Firebase project and Authentication UID for each student's results to appear under their website account.

### Administrator access

Create an email/password account in Firebase Authentication, or use an existing account, then run:

```powershell
php artisan firebase:admin administrator@example.com
```

Sign in and complete email verification. The command assigns administrator access without accepting a password or marking the email verified.

## Accounts and verification

Student enrollment supports teacher CSV imports into assigned blocks and individual student accounts created by an administrator. Administrators can create student or teacher accounts with temporary passwords; these users sign in normally, replace the temporary password, and verify their email. Manually created students apply to a block for teacher approval. Emails with a pending import invitation must complete New User activation, or have that invitation removed before manual account creation. Administrators monitor pending student activations and can remove pending invitations for correction. The public login page offers **New User** instead of open registration.

### Import students

1. Create blocks in **Manage Classes** and assign their teachers.
2. The assigned teacher opens **Import Students**, downloads the template, and prepares a UTF-8 CSV with exactly `Fullname,email,block`. Only the teacher's currently assigned blocks can be imported; ownership is checked again on submission. Column order and header capitalization may vary; quoted names containing commas are supported.
3. Upload up to 100 students per file (1 MB maximum). Preview names, emails, and matching blocks, then confirm the import. Duplicate emails within the file, missing fields, unknown blocks, and non-student accounts are flagged. Existing website students are skipped without changing credentials, names, membership, or scores.
4. The teacher downloads the import report and corrects failed rows before uploading again. Reimporting does not create duplicate invitations. To correct a pending invitation, the administrator removes it through **Pending Activations**, then the assigned teacher imports the corrected row.
   The Import Students page shows the exact preview/report expiry in Asia/Manila: previews last 15 minutes and row reports last one hour. Each teacher's latest 20 import summaries persist privately under `teacher_import_history/{uid}` in Realtime Database, without student names or emails. Reports remain available from history only while their cached data exists. Summary counts reflect the import outcome, not current activation status.
5. Students choose **New User**, enter the imported email, open the Firebase verification email, and select **Continue** after verification. Only then can they set a password. The emailed activation proof expires after one hour; password setup sessions last 15 minutes. A resend replaces the previous activation proof.
6. Students sign in using that email/password on the website and game. Their imported block becomes an application requiring teacher acceptance; import does not directly approve membership.

Set `APP_URL` to the actual public website URL and authorize its hostname in Firebase Authentication. Keep Firebase's default hosted email-verification action handler; its Continue button returns the student to `/new-user/activate`. No custom SMTP service or passwordless sign-in provider is needed. Test delivery, verification, Continue, and password setup on your deployed domain before using a real class list.

Existing website accounts continue to work without reactivation. Existing Unity accounts keep their Firebase UID, password, verification status, and game records. If they lack a website profile, import their email first, then have them use normal login (or Forgot Password); the authenticated login attaches their imported student profile without replacing the Unity account. Unlisted accounts cannot automatically create a new website profile.

This repository contains the Laravel website, not the Unity source. Remove Unity registration in the game project and direct new players to the website. Removing a client registration screen alone does not enforce enrollment: game access and Firebase security rules must independently check approved student access.

Invitations are stored server-side under `student_invitations/{sha256(normalized-email)}` in Realtime Database. Activation creates a Firebase Authentication account without a student-supplied password, then adds the password only after Firebase verification and a valid emailed proof. Raw activation proofs and passwords are not stored in the invitation. Keep invitations private in database rules; hashing an email key is not access control. CSV previews/reports use Laravel's shared cache, not session cookies (15-minute previews, one-hour reports). Back up the database and restrict service-account access.

Unverified users see the email-verification page before accessing protected dashboards. The website checks Firebase Authentication for the current verification status. Changing an account's email clears its verification status.

Student notification dropdowns show new teacher-approved block acceptances and separate game attempts, including replays with identical scores. Each attempt comes from `players/{uid}/attempts/{attemptId}` in Firestore using `level`, `score`, `completed`, and `finishedAt`. The score is the score earned on that run. Unity must save a new document with a finish timestamp for every finished run; overwritten or unsaved attempts cannot be reconstructed from level summaries. The reader queries only the signed-in student's latest 20 attempts, caches them for 30 seconds, and updates after page reload. The dropdown combines those attempts with block notices and shows the latest 10 updates; its badge counts available recent updates, not unread messages. New block acceptances are stored atomically with membership under `student_notifications/{uid}/{applicationId}` (latest 20 retained); existing memberships are not backfilled. Keep this node private to the server, alongside invitations. Account deletion removes the student's stored notices. No email or push notifications are sent.

Full names are used in greetings, account details, rosters, applications, and leaderboards. Supported fields are `fullname`, `fullName`, and `full_name`. The website also supports its full-name form value stored as `name`; a value matching the profile's username is ignored. Usernames and Authentication display names are not used as fallback labels. Missing names use neutral labels such as Student or Player.

## Performance

For faster page rendering, teacher and student notification dropdowns load separately through the authenticated `/notifications` endpoint after page load (or when the bell is opened). Without JavaScript, the dropdown links to the relevant applications or scoreboard page. Global leaderboards share a 30-second cache per Firebase project/database; names and scores may reflect that short delay. Firestore OAuth access tokens are encrypted in Laravel's server-side cache, isolated by service-account credentials/project, and refreshed before expiry. Credential rotation automatically changes the cache key. Keep `APP_KEY` stable and use the shared Redis cache on Vercel. Login, role, verification, and block-ownership checks remain live.

## Blocks and classes

Administrators create blocks and assign teachers through Manage Classes. Approved block members appear automatically in the corresponding roster. Administrators can also assign student memberships directly.

- Students must leave their current block before applying to another.
- A student can have one pending application and can cancel it before choosing another block.
- Assigned teachers accept or decline applications through Block Applications.
- Teachers remove members through Students > Remove student after confirmation.
- Removing block membership removes the student from rosters based on that block. Individual class assignments are managed separately.
- Leaving or removal preserves the student's account and game records.

Teachers with several classes can switch between them using the class selector. Individual records and removal actions are limited to currently assigned classes. Ownership and membership are checked again when an action is submitted.

Teacher Home lets the teacher select a class and level; overview totals and follow-ups refer to that selected level. Started counts include completed students, while unavailable results are excluded. Teacher Leaderboard has independent class and all-student level filters; changing either preserves the other section's selection. All-student results can show all levels or a single level across all blocks.

Blocks can be deleted only when they have no students, pending applications, imported invitations, or class assignments. Account and block deletion require confirmation. Deleting a teacher retains their classes for reassignment; deleting an account retains its Firestore game records and clears its matching enrollment invitation.

## Game results

The website reads these Firestore paths:

```text
players/{uid}
players/{uid}/levels/{levelId}
```

The player document supplies overall `points` and `totalAttempts`. Level documents supply `highestScore`, `bestGrade`, `bestTimeSec`, `attempts`, `completed`, and `lastPlayed`.

Personal results belong to the signed-in student's UID. Leaderboards show full names and highest scores. Teachers can view class progress and rankings, alongside all-student rankings. Dates use Philippine Time (UTC+8).

Level dropdowns discover available Firestore level documents automatically. A level such as `level2` appears after the game saves its first level document, even if nobody in the selected class has played it. Relevant result and level lookups are cached for up to 60 seconds. Publishing a level inside Unity alone does not create a Firestore record.

Missing records and unavailable results have separate display states. The website does not write scores or reset them when a student verifies an email or joins a block. Saving results for unverified Unity players depends on the game's code and Firestore rules.

## Data structure

| Database | Path | Purpose |
| --- | --- | --- |
| Realtime Database | `users/{uid}` | Profile, role, block membership, and pending application |
| Realtime Database | `blocks/{blockId}` | Block names |
| Realtime Database | `classes/{classId}` | Class and teacher assignments |
| Realtime Database | `teacher_classes/{teacherUid}/{classId}` | Teacher class index |
| Firestore | `players/{uid}` | Player profile and overall statistics |
| Firestore | `players/{uid}/levels/{levelId}` | Per-level game records |

Membership transactions check current profiles and class ownership together. They snapshot the Realtime Database root and retry conflicts up to three times; this approach is intended for the capstone's modest dataset.

## Security

Firebase Authentication manages passwords. Laravel stores session identity and credential metadata without retaining Firebase ID or refresh tokens. Protected requests check account status, role, verification, and credential state. Disabled or deleted accounts and changed credentials invalidate website sessions.

Protected routes use `firebase.session`, role middleware, and `account.ready` where verification and account setup are required. Account settings remain accessible before verification so users can correct their email.

Keep `.env`, the application key, databases, and service-account credentials private. Serve only the `public` directory. Passwords and sensitive SDK response bodies are excluded from application logs and validation flash data.

Realtime Database rules are stored in `firebase/database.rules.json`. Client writes to website profiles are denied; server operations use the Admin SDK after Laravel authorization. Firestore game-client rules are managed separately. Review and test rules before deploying them to a project containing game data.

With the Firebase CLI installed:

```powershell
firebase deploy --only database --project YOUR_PROJECT_ID
```

For website profile recovery and reconciliation:

```powershell
php artisan firebase:reconcile FIREBASE_UID
```

## Development checks

```powershell
php artisan test
php vendor/bin/pint --test
composer validate --no-check-publish
npm run build
```

Automated tests use mocked Firebase services and isolated session/cache stores. They do not require live credentials, send verification emails, or modify live accounts. Test security rules and the complete Unity-to-website flow in a separate staging project.

## Deployment

For Vercel, use the included container configuration and follow [VERCEL.md](VERCEL.md). It uses encrypted Redis sessions, shared cache, and private Firebase environment credentials. The SQL-based commands below apply to conventional PHP hosting.

Use a PHP-capable hosting environment with production dependencies, built frontend assets, and persistent session/cache storage. Multiple instances must share those stores.

Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` to the HTTPS address, `SESSION_ENCRYPT=true`, and `SESSION_SECURE_COOKIE=true`. Configure Firebase credentials and the SQL connection privately on the server.

```powershell
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ensure storage and cache directories have the required permissions and remove the Vite development `public/hot` file before production use. Back up SQL and Firebase data and monitor application logs. Prepare platform-specific configuration for the selected hosting provider.

## References

- [Laravel documentation](https://laravel.com/docs/12.x)
- [Firebase Authentication](https://firebase.google.com/docs/auth)
- [Firebase Admin SDK for PHP](https://firebase-php.readthedocs.io/)
- [Firestore REST API](https://firebase.google.com/docs/firestore/use-rest-api)
