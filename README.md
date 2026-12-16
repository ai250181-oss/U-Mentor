# U-Mentor: AI Study Companion & Performance Reporter

U-Mentor is a PHP and MySQL university learning platform developed for **BIC21203 Web Development**. It guides students through an integrated 7-stage learning cycle (**Learning Materials → Diagnostic Quiz → Performance Analysis → Weak Topic Identification → AI Micro-Tutor → Revision Planning → Performance Improvement**) while providing lecturers with authorised cohort performance insights and supporting **UN SDG 9 (Target 9.c)** via an **Accessible Learning & Feedback Centre**.

---

## 1. Project Structure (12 Distinct Pages)

### Public Pages
1. `index.php` — Home & Platform Overview
2. `about.php` — Background, Objectives, 7-Stage Learning Cycle & SDG 9.c Practices
3. `register.php` — Student Registration (bcrypt hashing, confirm password, duplicate check, CSRF)
4. `login.php` — Role-Based Authentication (`student` / `lecturer`)
5. `contact.php` — SDG 9 Accessible Learning & Feedback Centre (stored in `feedback`)
- `logout.php` — Session termination helper

### Student Pages (Authenticated `student` role)
6. `dashboard.php` — Personalised Student Dashboard (real quiz stats, weak topics, upcoming tasks)
7. `materials.php` — Learning Materials Manager (Full CRUD: Upload, Search/Filter, Edit, Download, Delete)
8. `quiz.php` — Diagnostic Quiz Engine (MySQL question bank, auto-scoring, weak topic detection, attempt review)
9. `analytics.php` — Learning Analytics (Chart.js trend & topic charts, strong/weak topic lists, history)
10. `tutor.php` — AI Micro-Tutor (3-step pedagogical guidance: Root Concept, Misconception, Analogy)
11. `planner.php` — Chronotype-Aware Revision Planner (Full CRUD: Early Bird / Standard Day / Night Owl)

### Lecturer Page (Authenticated `lecturer` role)
12. `lecturer_dashboard.php` — Authorised Class Performance Overview, Topic Attention Alerts & Teaching Interventions

### Supporting Directories
- `config/` — `database.php` (PDO MySQL connection), `ai.php` (optional server-side Gemini API key loader)
- `includes/` — `auth.php`, `functions.php`, `header.php`, `navbar.php`, `sidebar.php`, `footer.php`
- `assets/` — `css/style.css`, `js/script.js`, `images/` (6 lightweight SVGs), `media/` (accessible WAV focus cue + WebVTT captions)
- `database/` — `u_mentor.sql` (complete fresh database export), `migrations.sql` (non-destructive upgrade script), `ERD.md` (schema & Mermaid ERD)
- `uploads/` — Stored student learning materials (protected by `.htaccess` against script execution)

---

## 2. XAMPP Setup & Installation Guide

### Step 1: Set up XAMPP
1. Install **XAMPP** (PHP 8.x + MariaDB/MySQL + Apache).
2. Place the project folder inside `C:\xampp\htdocs\U-Mentor\` (accessible at `http://localhost/U-Mentor/`).

### Step 2: Start Apache and MySQL
1. Open **XAMPP Control Panel**.
2. Click **Start** next to **Apache** and **MySQL** (default port `3306`; if your XAMPP uses port `3307`, update `$host` in `config/database.php` to `127.0.0.1;port=3307`).

### Step 3: Import the SQL Database in phpMyAdmin
- **Option A — Fresh Installation (Recommended for new setups):**
  1. Open `http://localhost/phpmyadmin`.
  2. Click **Import** (top menu), choose `database/u_mentor.sql`, and click **Import** / **Go**. This creates the `u_mentor` database with all 10 related tables and sample data.
- **Option B — Upgrading an Existing `u_mentor` Database (Preserves existing data):**
  1. Select the existing `u_mentor` database in phpMyAdmin.
  2. Click **Import**, choose `database/migrations.sql`, and click **Import** / **Go**. All existing users, materials, quizzes, results, and study plans are preserved.

### Step 4: Configure the Database Connection
Verify `config/database.php`:
```php
$host = "localhost";
$dbname = "u_mentor";
$username = "root";
$password = "";
```

### Step 5: Open the Website
Navigate in your browser to:
```
http://localhost/U-Mentor/
```

---

## 3. Demonstration Accounts

| Role | Full Name | Email | Password | Authorised Scope |
|---|---|---|---|---|
| **Student** | Demo Student | `student.demo@u-mentor.edu.my` | `Student@123` | Student dashboard, materials, quizzes, analytics, tutor, planner |
| **Lecturer 1** | Dr. Farah Nordin | `lecturer.demo@u-mentor.edu.my` | `Lecturer@123` | Courses `BIC21203` & `BIC20904` |
| **Lecturer 2** | Assoc. Prof. Hafiz | `lecturer2.demo@u-mentor.edu.my` | `Lecturer@123` | Course `BIC10403` only (isolated from Lecturer 1) |

*(Existing baseline student accounts from `u_mentor.sql` are also preserved untouched.)*

---

## 4. Optional AI Integration (Gemini API — Server-Side Only)

By default, `tutor.php` runs in **Demonstration Mode** using U-Mentor's structured academic knowledge base and clearly labels every response as Demonstration Mode.

To enable live server-side Gemini AI responses without exposing keys to the browser:
1. Set an environment variable `GEMINI_API_KEY`, **or** create `config/ai.local.php`:
   ```php
   <?php
   return [
       'gemini_api_key' => 'YOUR_GEMINI_API_KEY_HERE',
       'gemini_model'   => 'gemini-2.0-flash',
   ];
   ```
2. `tutor.php` uses PHP cURL (`config/ai.php`) on the server and automatically switches its mode badge to **Live Gemini AI**.

---

## 5. Security & Accessibility Highlights

- **Prepared Statements (PDO):** Parameterised queries (`EMULATE_PREPARES => false`) across all modules.
- **Authentication & Sessions:** `password_hash()` / `password_verify()`, `session_regenerate_id(true)`, `httponly` & `samesite=Lax` session cookies.
- **CSRF & XSS Protection:** Per-session CSRF tokens (`hash_equals`) on all state-changing forms; `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` on all dynamic output.
- **Ownership & Role Checks:** Students can only modify/delete their own `learning_materials`, `study_plans`, and `quiz_results`; lecturers can only view enrolled students and results for courses assigned to their `lecturer_id`.
- **Upload Security:** Extension allow-list, `finfo_file()` MIME check, 5 MB limit, randomised filenames, and `uploads/.htaccess` blocking PHP execution.
- **SDG 9.c Accessibility:** Semantic HTML5 landmarks, skip-to-content link, visible keyboard focus outlines, high-contrast palette, responsive sidebar/navbar, SVG illustrations, and captioned audio focus cue with transcript.

---

## 6. Remaining Limitations

- Live generative AI explanations require adding a server-side `GEMINI_API_KEY`; otherwise the tutor runs in transparent Demonstration Mode.
- Google Calendar sync is intentionally omitted so the local XAMPP revision planner remains self-contained and reliable offline.
- Accessibility measures follow practical engineering best practices rather than formal third-party WCAG audit certification.
