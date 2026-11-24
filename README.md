# AIWise — AI Literacy and Responsible Use Learning Hub

**Philosophy:** *Learn. Verify. Think.*  
**Institution:** CARD MRI Development Institute (CMDI), Bay 2 Campus  
**Target Users:** Grade 11 and Grade 12 TVL-ICT Students, Teachers, and Administrators  
**Stack:** Native PHP 8.2 (PDO), MySQL/MariaDB, HTML5, Custom CSS3, Vanilla JavaScript (Windows 11 + XAMPP)

---

## 1. Overview

AIWise is a standalone educational Learning Management Platform designed around research on Generative AI usage and academic performance/engagement among Grade 11 and Grade 12 TVL-ICT students. It equips students to use Generative AI as a supplementary learning resource while strengthening critical verification, ethical integrity, data privacy, and independent thinking—without requiring any external AI vendor or live API key.

### Key Implemented Features
- **Public Website & Custom Branding:** Responsive homepage introducing AIWise, custom local SVG logo & favicon, 5-module curriculum preview, learning features showcase, and dedicated login page.
- **Role-Based Authentication & Security:** Username/password authentication (`password_hash()` / `password_verify()`), administrator-managed account provisioning (no public self-registration), forced first-login temporary password changes, password resets, CSRF tokens on all POST forms, session ID regeneration, and idle session timeouts.
- **5-Module, 15-Lesson Curriculum:**
  1. *Understanding Generative AI* (3 lessons + *AI Application Identification*)
  2. *Effective AI Prompting* (3 lessons + *Prompt Improvement Challenge*)
  3. *AI Response Verification* (3 lessons + *AI Response Detective*)
  4. *Responsible AI and Academic Integrity* (3 lessons + *Responsible AI Decision Scenarios*)
  5. *Independent Learning with AI* (3 lessons + *Think First, Verify, and Reflect*)
- **Structured Lessons & Practice Knowledge Checks:** Every lesson contains all 9 structured sections plus a 5-question practice quiz (75 quiz questions total) with automatic evaluation and explanations.
- **Guided Sequential Progression (Backend-Enforced):** Lessons unlock sequentially (1 -> 2 -> 3). Next modules remain locked until all 3 lessons are completed, the practical activity is approved by a teacher/admin, and the final module assessment is passed with at least 70%.
- **Practical Activities & Private Storage:** Interactive scenario analysis, written explanations, reflections, and optional document attachments (`PDF`, `DOC`, `DOCX`, `TXT`; max 3 files, 10 MB each) validated with PHP `finfo` and stored outside `public/` under randomized filenames. Teachers review submissions, request revisions with written feedback, track version history, and approve mastery.
- **Final Module Assessments:** 20-question bank per module (100 questions total) across multiple-choice, true/false, scenario, and identification items. Each attempt randomly selects 10 questions, randomizes answer choices, enforces a 70% pass requirement, provides post-submission explanations and review topics, and allows unlimited retakes.
- **Role-Scoped Announcements, PDF Reports & Backups:** Campus-wide and section-scoped announcements; pure-PHP PDF 1.4 reports for all 6 report types; manual and Task-Scheduler-ready SQL backups stored in private storage with checksum verification and validated recovery.
- **Provider-Independent AI Boundary:** `App\Services\AI\AIProviderInterface` and `AIProviderFactory` operate in offline curated mode today and isolate any future external AI provider integration.

---

## 2. Project Structure

```text
C:\xampp\
├── AIWise-private-storage\
│   ├── submissions\              # Randomized private student attachments
│   └── backups\                  # Private SQL backup dumps
└── htdocs\AI Wise\
    ├── app\
    │   ├── Controllers\          # HTTP controllers (Public, Auth, Student, Teacher, Admin, etc.)
    │   ├── Core\                 # Lightweight regex Router
    │   ├── Helpers\              # env, database/PDO, url, security, view helpers
    │   ├── Middleware\           # AuthMiddleware (auth, roles, forced password change)
    │   └── Services\             # Progress, Auth, FileStorage, Activity, Assessment, Announcement, PdfBuilder, Report, Backup, AI
    ├── config\                   # app.php, database.php, ai.php
    ├── database\
    │   ├── schema.sql            # Relational MySQL/MariaDB schema
    │   ├── seed_curriculum.php   # Idempotent 5-module, 15-lesson, 100-question bank seeder
    │   ├── create_admin.php      # CLI administrator setup utility
    │   ├── auto_backup.php       # CLI script for Windows Task Scheduler backups
    │   └── seeds\                # Modular curriculum & assessment datasets
    ├── public\                   # Apache web root (index.php, .htaccess, assets/, favicon.ico)
    ├── resources\views\          # Layouts, public, auth, profile, student, teacher, admin, errors
    ├── routes\web.php            # Application route definitions
    ├── storage\logs\             # Application logs
    └── tests\verify_e2e.php      # End-to-end HTTP + DB verification suite
```

---

## 3. Local Installation Guide (Windows 11 + XAMPP)

1. **Start XAMPP Services:**
   - Open XAMPP Control Panel and start **Apache** and **MySQL**.
2. **Verify Environment & Database Configuration:**
   - Ensure `.env` exists in `C:\xampp\htdocs\AI Wise\.env` (copied from `.env.example`) with your MySQL credentials (`DB_NAME=aiwise_db`, `PRIVATE_STORAGE_PATH="C:\xampp\AIWise-private-storage"`).
3. **Ensure Private Storage Directories Exist:**
   - Create `C:\xampp\AIWise-private-storage\submissions` and `C:\xampp\AIWise-private-storage\backups`.
4. **Import Database Schema:**
   - Via phpMyAdmin: import `database/schema.sql`.
   - Or via Command Prompt / PowerShell:
     ```cmd
     C:\xampp\mysql\bin\mysql.exe -u root < "C:\xampp\htdocs\AI Wise\database\schema.sql"
     ```
5. **Seed Initial Academic Structure & Curriculum:**
   ```cmd
   C:\xampp\php\php.exe "C:\xampp\htdocs\AI Wise\database\seed_curriculum.php"
   ```
6. **Create the Initial Administrator Account:**
   - Option A (CLI):
     ```cmd
     C:\xampp\php\php.exe "C:\xampp\htdocs\AI Wise\database\create_admin.php" --username=admin --name="Campus Administrator"
     ```
   - Option B (Browser Setup): When no administrator exists yet, visit `http://localhost/AI%20Wise/public/setup` to create the first administrator. Once created, `/setup` locks automatically (`403 Forbidden`).
7. **Open AIWise in Your Browser:**
   - Visit `http://localhost/AI%20Wise/public/` (or `http://localhost/AI%20Wise/`).
8. **Log In and Provision Users:**
   - Sign in as Administrator -> go to **User Management** -> create Teacher and Student accounts -> share their auto-generated temporary passwords securely.
   - Teachers and students log in at `/login`, replace their temporary password on first login, and access their role-specific dashboards.

---

## 4. Progress Calculation Formula

Student progress displayed on dashboards and PDF reports is calculated directly from live database records in `App\Services\ProgressService`:

- Each of the **5 published modules** contributes **5 milestones**:
  1. Lesson 1 completed (`lesson_progress.status = 'completed'`)
  2. Lesson 2 completed
  3. Lesson 3 completed
  4. Practical Activity approved (`activity_submissions.status = 'approved'`)
  5. Final Module Assessment passed (`assessment_attempts.passed = 1`, score >= 70%)
- **Total curriculum milestones:** `25` (`5 modules * 5 milestones`).
- **Overall Progress %:** `round((completed_milestones / total_milestones) * 100, 1)`.

---

## 5. Database Backup & Windows Task Scheduler

- **Manual Backups & Recovery:** Administrators can create, download, and restore validated SQL backups from **Backups & Recovery** (`/admin/backups`). Restoring requires typing `RESTORE` and automatically creates a `pre_restore` safety snapshot beforehand.
- **Optional Scheduled Backups:** Automatic backups are **not enabled by default**. To schedule daily or weekly backups on Windows 11:
  1. Open **Windows Task Scheduler** -> **Create Basic Task**.
  2. Choose your desired schedule trigger.
  3. Set Action to **Start a program**:
     - Program/script: `C:\xampp\php\php.exe`
     - Add arguments: `"C:\xampp\htdocs\AI Wise\database\auto_backup.php"`
  4. Test by right-clicking the task -> **Run**, and verify a `scheduled` entry appears in **Backups & Recovery**.

---

## 6. Future External AI Provider Integration

AIWise operates independently of external AI APIs in this release. When your institution selects an external AI provider:
1. Create an adapter implementing `App\Services\AI\AIProviderInterface` inside `app/Services/AI/`.
2. Register the provider in `App\Services\AI\AIProviderFactory::make()`.
3. Set `AI_PROVIDER`, `AI_API_KEY`, `AI_MODEL`, and `AI_ENDPOINT` inside `.env` (never commit secrets).

---

## 7. Running Automated Verification

To execute the live end-to-end verification suite against Apache + MariaDB:

```cmd
C:\xampp\php\php.exe "C:\xampp\htdocs\AI Wise\tests\verify_e2e.php"
```
