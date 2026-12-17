# U-Mentor: Study Companion & Performance Reporter

U-Mentor is a local PHP/MySQL educational platform for students and lecturers. It uses PDO, PHP sessions, HTML, CSS and JavaScript without external services.

## Roles and features
- Students register publicly, sign in, manage personal learning materials, take diagnostic quizzes, review results and analytics, and manage revision tasks.
- Lecturers sign in to monitor enrolled students, quiz performance and topic accuracy for assigned courses only.
- Administrators create lecturer accounts and assign courses using the existing administrator workspace. No public administrator registration is available.
- Contact and feedback are available through the contact page.

## XAMPP installation (Windows)
1. Back up the existing project folder and export the existing database in phpMyAdmin before changing files.
2. Copy the project into `C:\xampp\htdocs\U-Mentor`. Keep any newer files in the existing uploads directory.
3. Start Apache and MySQL in XAMPP. Open `http://localhost/phpmyadmin`.
4. Existing expanded database: keep it unchanged. Do not import either full SQL dump or rerun the historical migration. This update needs no schema change.
5. Fresh isolated installation only: import `database/u_mentor.sql` into an empty database. It is a historical snapshot containing accounts and records and DROP TABLE statements. Never import it over a live database. The root SQL file is an older snapshot, not the current schema.
6. Older schema only: after backup, review `database/schema_upgrade_only.sql` and run it against a test copy first (MariaDB 10.4+). It adds schema objects but does not seed courses or accounts; course and quiz setup may still be needed. The historical `database/migrations.sql` includes demo accounts and data updates and is not intended for routine use.
7. Check `config/database.php`. Local XAMPP defaults are root and an empty password; use a restricted database account and set UM_DB_USER and UM_DB_PASSWORD in the server environment when configured. Do not expose XAMPP to the public internet.
8. Open `http://localhost/U-Mentor/`.

## Login and account management
Students register at register.php. Existing accounts retain their passwords. Login redirects students to dashboard.php, lecturers to lecturer_dashboard.php and administrators to admin_lecturers.php.

To create an administrator, open Command Prompt on the local server:

```bat
cd /d C:\xampp\htdocs\U-Mentor
C:\xampp\php\php.exe scripts\create_admin.php
```

Enter your own name, email and strong unique password when prompted. The existing CLI utility echoes typed input, so run it privately. Do not pass passwords as command-line arguments. Sign in as administrator, create a lecturer account and optionally assign a course. Assigning an already assigned course transfers its lecturer access. Share the new credentials privately. Existing demo accounts in the historical snapshot have previously documented passwords; do not expose them on a network. No existing password is changed by this update.

## Folder structure
- Root PHP pages: public pages, student modules, lecturer dashboard and administrator workspace.
- `includes/`: shared authentication, navigation, layout and functions.
- `config/`: PDO database connection.
- `assets/`: local CSS, JavaScript and illustrations.
- `uploads/`: existing learning materials.
- `database/`: historical database snapshots, migration and ERD.
- `scripts/`: command-line administrator setup.

## Verification
See TESTING.md for the local acceptance checklist. PHP syntax and shared JavaScript syntax were checked; database and browser tests must be performed on XAMPP.
