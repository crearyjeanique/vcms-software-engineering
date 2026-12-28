# VCMS: Video Club Management System

A web application for running a video rental club. Visitors browse the catalog, staff check videos out and back in, members view their loans, and administrators manage inventory and review activity.

Built to run locally on **XAMPP** (Apache, MySQL/MariaDB, PHP), using PDO, Bootstrap 5 and vanilla JavaScript. No framework, build step or cloud database.

> **Status:** in development. Some features do not currently work. See [Known issues](#known-issues) before running the app.

## Features

- Public catalog with search by title, certificate and genre, showing available copy IDs
- Role-based access to pages
- Checkout with age, borrowing limit, copy condition and staff self-processing checks
- Second-staff authorization for staff personal rentals
- Returns with automatic late fees and damage penalties
- Loan history and profile pages for borrowers
- Administrator inventory and activity pages
- 30-minute inactivity timeout

## Roles

| Role | Access | Active loan limit |
|---|---|---|
| Guest | Catalog, sign in | None |
| Club Member | Catalog, own loans, profile | 5 |
| Staff Personal | Catalog, own loans, profile | 10 |
| Staff On-Duty | Catalog, checkout, returns | Cannot borrow |
| System Administrator | Catalog, checkout, returns, inventory, reports | Cannot borrow |

## Business rules

| Rule | Value |
|---|---|
| Loan period | 7 days |
| Late fee | $1.50 per calendar day past due |
| Damage penalty | $25.00; the copy is removed from available stock |
| Age check | Borrower must meet the title's minimum age |
| Staff rentals | Staff cannot process their own checkout; accounts sharing an `employee_key` count as the same person |

Certificates are `G`, `PG`, `PG13` and `GA`. Fees are recorded as assessed charges. Payments are not tracked.

## Architecture

VCMS is a three-tier application with an MVC-style structure, deployed on one local XAMPP server.

| Tier | Technology | Responsibility |
|---|---|---|
| Presentation | HTML5, CSS3, Bootstrap 5, JavaScript | Responsive pages and forms in the browser |
| Application | PHP (object-oriented) on Apache | Sessions, access control, business rules, fees |
| Data | MySQL/MariaDB via PDO | Persistence, foreign keys, transactions |

## Getting started

### Requirements

- [XAMPP](https://www.apachefriends.org/) with PHP 8.0 or later (the backend tests were run on PHP 8.2.12)
- A modern browser (Chrome, Firefox or Edge)
- Git

### Installation

1. Clone the repository into XAMPP's `htdocs` folder.

   | OS | `htdocs` location |
   |---|---|
   | Windows | `C:\xampp\htdocs` |
   | macOS | `/Applications/XAMPP/xamppfiles/htdocs` |
   | Linux | `/opt/lampp/htdocs` |

   ```bash
   cd <your htdocs folder>
   git clone https://github.com/crearyjeanique/vcmd-software-engineering.git vcms
   ```

2. Start **Apache** and **MySQL** from the XAMPP Control Panel (on Linux, `sudo /opt/lampp/lampp start`).

3. Open <http://localhost/phpmyadmin>, choose **Import**, and import `sql/vcms_db.sql`. This creates the `vcms_db` database.

4. In phpMyAdmin, select `vcms_db`, open the **SQL** tab and add the `genre` column, which the catalog needs but the schema file does not yet include.

   ```sql
   ALTER TABLE videos ADD COLUMN genre VARCHAR(30) NOT NULL DEFAULT 'General';
   ```

5. Load the demo data from the `htdocs/vcms` folder using XAMPP's PHP.

   | OS | Command |
   |---|---|
   | Windows | `C:\xampp\php\php.exe seed.php --demo` |
   | macOS | `/Applications/XAMPP/xamppfiles/bin/php seed.php --demo` |
   | Linux | `/opt/lampp/bin/php seed.php --demo` |

6. Open <http://localhost/vcms/>.

### Database configuration

The defaults match a fresh XAMPP install, so no changes are normally needed.

| Variable | Default |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `vcms_db` |
| `DB_USER` | `root` |
| `DB_PASSWORD` | empty |

If your MySQL uses different values, set them for Apache with `SetEnv` (for example, `SetEnv DB_PASSWORD "your-password"`) in your Apache configuration, then restart Apache. Command-line scripts need the same variables set in the terminal. Never commit a real password.

### Demo accounts

All new demo accounts use the password `DemoPass123!`.

| Username | Role |
|---|---|
| `demo_member` | Club Member |
| `demo_personal` | Staff Personal |
| `demo_duty` | Staff On-Duty |
| `demo_admin` | System Administrator |

These are for local demonstration only. Apache will also serve files in this folder such as the SQL schema and `.git`, so do not expose the server to a network.

## Project structure

```text
.
├── index.php          # Front controller and routing
├── config/config/     # Database connection
├── controllers/       # Authentication, checkout, return
├── models/            # User, VideoCopy, Rental, Fee
├── views/             # Page templates and helpers
├── assets/            # CSS, JavaScript, Bootstrap
├── sql/               # Database schema
├── tests/             # PHP and browser tests
└── seed.php           # Demo data
```

## Database

| Table | Purpose |
|---|---|
| `users` | Accounts, roles, dates of birth, employee keys |
| `videos` | Titles, certificates, price bands, daily rates |
| `video_copies` | Physical copies, condition, availability |
| `rentals` | Checkout, due and return dates, status |
| `fees` | Late fees and damage penalties |
| `rental_approvals` | Second-staff authorizations |

## Testing

> **Warning:** the tests delete data. Use a separate database whose name ends in `_test`. Do not run `test_return.php` against real data: its database name safety check is commented out.

Make a copy of `sql/vcms_db.sql`, replace both occurrences of `vcms_db` with `vcms_test`, and import the copy in phpMyAdmin. Then run the PHP tests with XAMPP's PHP.

macOS:

```bash
DB_NAME=vcms_test /Applications/XAMPP/xamppfiles/bin/php tests/run.php
```

Linux:

```bash
DB_NAME=vcms_test /opt/lampp/bin/php tests/run.php
```

Windows (PowerShell):

```powershell
$env:DB_NAME='vcms_test'
C:\xampp\php\php.exe tests/run.php
Remove-Item Env:DB_NAME
```

The suite covers age calculation, ID validation, access helpers, checkout and return rules, transaction rollback, login and query timing. It tests the classes and helpers directly, not the routing in `index.php`. Results are written to `tests/results.json`.

Browser tests are in `tests/browser-tests.cjs`. They require Node.js, Playwright and the fixtures left by `tests/run.php`. They are hard-coded to `http://127.0.0.1:8000`, not the Apache address, so serve the app with PHP's built-in server with `DB_NAME=vcms_test` set. They expect behaviour listed under Known issues, so some will fail.

## Known issues

- **Checkout ends in an error:** `index.php` calls `urlendcode()` instead of `urlencode()`. The rental is saved before the error occurs.
- **Inventory actions do nothing:** there are no handlers for adding titles, registering copies or retiring copies.
- **Messages are not shown:** success and error messages are passed in the URL but never displayed.
- **No CSRF validation:** forms send a token that the server does not check.
- **Second-staff password is not verified:** only the authorizer's ID is used.
- **Session ID is not regenerated at login.**
- **Report date filter is ignored:** totals cover all records, and the table shows the latest 50 rentals.
- **Overdue status is not set automatically.** Late fees are still calculated on return.
- **Rental charges are not calculated:** daily rates are displayed only.
- **No account management screen:** the requirements call for administrators to manage member accounts, but only the demo seed script creates them.
- **No availability filter:** the requirements list search by availability; the catalog only shows copy counts.

## Third-party software

[Bootstrap](https://getbootstrap.com/) is included under the MIT License. See `assets/vendor/LICENSE`.
