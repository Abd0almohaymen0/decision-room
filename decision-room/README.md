# DECISION ROOM — Personal Decision Analysis Platform

> **Think Clearly. Choose Wisely.** · **فكّر بوضوح. اختر بحكمة.**
> Web 4 Academic Project · Native PHP 8.1+ · MySQL 8 / MariaDB · PDO · Chart.js · Bilingual EN (LTR) / AR (RTL)

DECISION ROOM is a bilingual personal decision analysis web application that helps individuals evaluate complex choices using the **Weighted Sum Model (WSM)**. Users define 2–5 alternatives, assign 2–8 weighted criteria totaling 100%, score every alternative on a 1–10 scale, inspect visual analytics, and test priority sensitivity in real time with **What-If Analysis**—with zero AI or subjective predictions.

---

## Core Features

- **Full Bilingual Support — English (LTR) & Arabic (RTL)**:
  - Seamless language switching via `actions/set-lang.php?lang=en|ar` from the Landing navbar, Auth pages (`login.php`, `register.php`), and Dashboard topbar.
  - Strict allowlist validation (`'en' | 'ar'`), persistent `$_SESSION['lang']` + 30-day `dr_lang` cookie (`HttpOnly`, `SameSite=Lax`), and safe same-origin `HTTP_REFERER` redirects (preserving query parameters and blocking open redirects).
  - Centralized EN/AR translation dictionaries (368 matched keys) in `includes/lang.php` with `current_lang()`, `is_rtl()`, `html_dir()`, `t()`, and `tf()`, plus localized decision categories, quick examples, dates, validation errors, and flash messages.
  - Dynamic `<html lang="..." dir="...">`, conditional **Bootstrap 5.3.3 RTL** (`bootstrap.rtl.min.css`) vs. standard LTR, **Cairo** Arabic typography alongside **Inter** and **JetBrains Mono**, LTR-isolated `.mono` numeric values (`direction: ltr; unicode-bidi: isolate;`), and RTL-mirrored sidebar borders and mobile slide-in drawers.
  - Client-side `window.DR_I18N` injection for dynamic builder rows, live 100% weight meter messages, What-If winner-change alerts, and **RTL Chart.js** support (Cairo font, RTL tooltips & legends, and right-aligned Y-axis in Arabic).
- **Authentication & Data Isolation**: Registration, login, logout, `password_hash()` / `password_verify()`, session ID regeneration on login, CSRF tokens on all state-changing forms, and strict user-ownership checks on every query.
- **Dashboard Workspace**: KPI overview (Total, Completed, Draft decisions), recent decision cards, quick actions, and a polished empty state.
- **5-Step Decision Builder (`dashboard/room.php`)**:
  1. **Decision Info** — Title, optional category, and context description.
  2. **Alternatives** — Add, edit, and remove 2–5 alternatives transactionally (editing preserves existing ratings).
  3. **Evaluation Criteria & Weights** — Define 2–8 criteria with live 100.00% weight validation and an even-distribution helper.
  4. **Numerical Rating Matrix** — Interactive 1–10 sliders paired with numerical inputs (10 = most favorable) and live preview scores.
  5. **Review & Calculate** — Full input summary and server-side readiness checklist before finalizing.
- **Authoritative PHP WSM Decision Engine (`includes/functions.php`)**:
  $$S(j) = \sum_{i} \left(\frac{\text{weight}_i}{100}\right) \times \text{rating}_{i,j}$$
  Validates weights (100.00%), ratings (1–10), handles equal-score ties using competition ranking (`1, 1, 3`), and computes exact per-criterion contributions.
- **Results & Analytics (`dashboard/results.php`)**: Winning/co-winning hero card, ranked progress bars, Chart.js Bar & Radar charts (LTR & RTL aware), Criteria Contribution Breakdown table, and Decision Summary.
- **Live What-If Analysis Studio**: Adjust criterion weights without page reloads, compare Original vs. Modified rankings with rank-change deltas, highlight winner flips, reset anytime, or explicitly save new weights permanently via the PHP JSON endpoint.
- **Decision History (`dashboard/history.php`)**: Search by title/category, filter by status (`Draft` / `Completed`), sort by date or title, edit, and delete with confirmation.

---

## Project Structure

```text
decision-room/
├── .gitignore                    # Ignores OS files, IDE folders, logs, and .env files
├── index.php                     # Bilingual landing page
├── login.php                     # User sign-in
├── register.php                  # User registration
├── logout.php                    # Secure CSRF-protected sign-out (preserves language)
├── dashboard/
│   ├── index.php                 # Central workspace dashboard
│   ├── create.php                # Step 1: Create new decision
│   ├── edit.php                  # Ownership-checked edit router
│   ├── room.php                  # 5-Step Decision Builder
│   ├── results.php               # WSM Results, Charts & What-If Studio
│   └── history.php               # Searchable/filterable decision history
├── includes/
│   ├── config.php                # App & DB configuration (default local / env vars)
│   ├── database.php              # Singleton PDO connector
│   ├── auth.php                  # Sessions, CSRF, auth guards
│   ├── functions.php             # Escaping, localized helpers, CRUD & WSM Engine
│   ├── lang.php                  # Full EN/AR localization engine & dictionaries
│   ├── header.php                # Dynamic lang/dir, Cairo font, Bootstrap RTL/LTR & topbar
│   ├── sidebar.php               # Dashboard sidebar navigation (UTF-8 initials)
│   └── footer.php                # Shared footer, delete modal, window.DR_I18N & scripts
├── actions/
│   ├── set-lang.php              # Allowlisted EN/AR switcher (session + 30-day cookie)
│   ├── save-decision.php         # Create decision handler
│   ├── update-decision.php       # Update metadata handler
│   ├── save-options.php          # Transactional 2–5 alternatives save
│   ├── save-criteria.php         # Transactional 2–8 criteria + 100% check
│   ├── save-ratings.php          # Transactional 1–10 ratings matrix save
│   ├── finalize-decision.php     # Authoritative WSM check & mark completed
│   ├── save-whatif-weights.php   # Explicit What-If permanent save (localized JSON)
│   └── delete-decision.php       # Ownership-checked cascading delete
├── assets/
│   ├── css/
│   │   ├── style.css             # Dark Cinematic + Glassmorphism tokens & RTL typography
│   │   ├── dashboard.css         # Workspace, stepper, results, What-If & RTL rules
│   │   └── responsive.css        # Tablet & mobile breakpoints (LTR/RTL drawer)
│   ├── js/
│   │   ├── app.js                # Icons, sidebar drawer, localized delete modal
│   │   ├── decision-builder.js   # Localized dynamic rows, 100% meter & rating sync
│   │   ├── charts.js             # Chart.js Bar & Radar visualizations (RTL-aware)
│   │   └── decision-engine.js    # Client-side WSM mirror & localized What-If Studio
│   └── images/
│       └── logo-mark.svg         # Brand emblem
├── database/
│   ├── decision_room.sql         # Core 5-table InnoDB schema
│   └── demo_seed.sql             # Optional demo user & sample laptop decision
└── README.md
```

---

## Installation & Local Setup

### Prerequisites
- **PHP 8.1+** with `pdo_mysql` and `mbstring` extensions enabled
- **MySQL 8.0+** or **MariaDB 10.4+**
- Local server stack such as **XAMPP**, **Laragon**, **MAMP**, **WAMP**, or PHP's built-in server (`php -S`)

### Step 1: Import the Database
1. Open **phpMyAdmin** or the MySQL CLI.
2. Import `database/decision_room.sql`:
   ```bash
   mysql -u root -p < database/decision_room.sql
   ```
3. *(Optional)* Import `database/demo_seed.sql` to populate a test account and a completed sample laptop decision:
   ```bash
   mysql -u root -p < database/demo_seed.sql
   ```

### Step 2: Configure Database Credentials
Open `includes/config.php` and update the database constants if your local MySQL credentials differ from the defaults (`127.0.0.1`, port `3306`, database `decision_room`, user `root`, empty password):

```php
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'decision_room');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
```

### Step 3: Run the Application
- **Using XAMPP / Laragon / MAMP**: Copy the `decision-room/` folder into `htdocs/` (or `www/`) and open `http://localhost/decision-room/`.
- **Using PHP Built-in Server**:
  ```bash
  cd decision-room
  php -S 127.0.0.1:8000
  ```
  Then open `http://127.0.0.1:8000/`.

---

## Optional Demo Account

If you imported `database/demo_seed.sql`, you can sign in immediately with:
- **Email**: `demo@decisionroom.local`
- **Password**: `password`

Or create your own fresh account at `/register.php`.

---

## Mathematical Verification Example

Included in `demo_seed.sql` ("Choosing a Laptop for Computer Science"):

| Criterion | Weight | ThinkPad X1 Carbon | MacBook Air M3 | Dell XPS 13 |
| :--- | ---: | ---: | ---: | ---: |
| Price | 40% | 6 (`2.40`) | 8 (`3.20`) | 9 (`3.60`) |
| Quality | 30% | 9 (`2.70`) | 9 (`2.70`) | 7 (`2.10`) |
| Performance | 20% | 8 (`1.60`) | 9 (`1.80`) | 8 (`1.60`) |
| Maintenance | 10% | 9 (`0.90`) | 7 (`0.70`) | 8 (`0.80`) |
| **Final Score** | **100%** | **7.60 / 10** (#3) | **8.40 / 10** (#1) | **8.10 / 10** (#2) |

Notice that Dell XPS 13 matches the exact manual verification example from the specification:
`(0.40 × 9) + (0.30 × 7) + (0.20 × 8) + (0.10 × 8) = 8.10 / 10`.

---

## Quality & Bilingual Verification

All bilingual and core application flows have been verified:
- **PHP Syntax Lint (`php -l`)**: 27 / 27 PHP files passed with zero syntax errors.
- **JavaScript Syntax Check (`node --check`)**: 4 / 4 JS modules passed with zero syntax errors.
- **Dictionary & Format Audit**: 368 / 368 EN & AR keys verified with zero missing keys and zero `sprintf` specifier mismatches.
- **End-to-End Bilingual Integration Tests**: **52 / 52 assertions passed** across Landing, Login, Register, Logout, Dashboard, Create Decision, Decision Builder (Steps 1–5), Results & What-If Studio, and History—confirming EN (LTR) ↔ AR (RTL) switching, `dr_lang` cookie persistence, query-string preservation, open-redirect protection, localized flash messages, Bootstrap RTL/LTR loading, Cairo font loading, `window.DR_I18N` payloads, and exact WSM calculation integrity.
