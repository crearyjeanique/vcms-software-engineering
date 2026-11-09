# Run your VCMS project

This package completes Anthony's frontend tasks against the uploaded develop snapshot d07e9e57a93de91ca0e3b0d1d290a276c335a482. It includes backend fixes needed by the screens; review those changes with Jeanique before merging. No GitHub push or pull request has been made.

## Start on Windows with XAMPP

1. Start Apache and MySQL in the XAMPP Control Panel. PHP 8.0 or newer is required (tested on PHP 8.3).
2. Put this folder in C:\xampp\htdocs\vcms. The index.php file should be directly inside vcms.
3. Open http://localhost/phpmyadmin.
4. NEW database: import sql/vcms_db.sql. EXISTING team database: back it up, then run sql/upgrade_frontend.sql ONCE instead. Do not run both installation paths. Existing database name must be vcms_db, or adapt the USE statement and DB_NAME together.
5. Database defaults are 127.0.0.1, port 3306, database vcms_db, user root, blank password (local XAMPP defaults). Configure DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD environment variables if different, or edit config/config/db.php locally; never commit credentials.
6. Open Command Prompt in this folder and run:

    C:\xampp\php\php.exe seed.php --demo

7. Visit http://localhost/vcms/index.php. Do not double-click PHP files.

New demo accounts: demo_member, demo_personal, demo_duty, demo_admin. Password: DemoPass123! The seed command prints their actual IDs and adds sample films. It does not overwrite existing accounts. These are local demo credentials only.

## Quick demonstration

Sign in as demo_admin and check the Inventory page for copy IDs. Sign out and sign in as demo_duty; check out an available copy to the printed demo_member ID. Confirm the due date. Open Returns and return that copy as GOOD or DAMAGED; damaged returns show $25 and remove the copy from available stock. Sign in as demo_member to view My loans, or demo_admin to view Reports.

Staff personal checkout requires employee_key linkage. The demo staff personal, duty and admin accounts represent three different employees. Enter demo_admin's ID and password in the second-staff authorization panel while signed in as demo_duty. For real staff accounts, set identical employee_key values on personal/on-duty accounts belonging to the same person. Do not use the same key for different employees.

## Files and schema

index.php routes requests; views contains PHP templates; assets/css/style.css and assets/js/main.js contain styles/validation. Bootstrap 5.3.3 is bundled locally with its license, so no CDN is needed. Controllers retain the group's class names and use the existing models.

The upgrade adds users.employee_key, video_copies.retired_at, rental_approvals, and makes rentals.return_date nullable. The 7-day loan period comes from the uploaded backend. Admin reports show fees assessed, not collected revenue, because payment collection is not implemented. Availability updates at page load/search and is rechecked transactionally on checkout, not pushed continuously to open tabs.

## Tests

Do not run destructive test scripts against the team's database. tests/run.php checks that DB_NAME ends in _test, then resets that disposable database. Create a separate vcms_test database using a copy of the schema with vcms_db replaced by vcms_test. In a Command Prompt:

    set DB_NAME=vcms_test
    C:\xampp\php\php.exe tests\run.php

For browser tests, install Node.js, then from the project folder run:

    npm install --no-save playwright
    npx playwright install chromium
    set DB_NAME=vcms_test
    C:\xampp\php\php.exe tests\run.php
    C:\xampp\php\php.exe -S 127.0.0.1:8000

Keep that server running. In a second terminal, run node tests/browser-tests.cjs. Run the PHP test fixture first; browser tests depend on its IDs and state. Evidence is generated under output/. This browser suite uses its default localhost test URL only.

Old root-level test_*.php files are historical scripts; they use obsolete hardcoded account assumptions. Use tests/run.php for current assertions.

## GitHub submission

In your real cloned repository (this downloaded ZIP has no Git history):

    git switch develop
    git pull origin develop
    git switch -c feature/anthony-vcms-ui-testing

Copy the changed/new files from this package into that clone; compare against any newer teammate changes first. Keep your clone's .git folder. Read docs/CHANGES.md and review the SQL upgrade and backend changes. Then:

    git add index.php views assets controllers models config sql seed.php tests docs START_HERE.md test_auth.php test_checkout.php test_return.php
    git diff --cached --stat
    git commit -m "Complete VCMS frontend and testing"
    git push -u origin feature/anthony-vcms-ui-testing

Open a pull request with base develop and your feature branch as compare. Use docs/PULL_REQUEST.md for its description. Do not merge it yourself; let your teammate review. Task F remains pending until these steps are completed in your authenticated GitHub account.

## Remaining group decisions

Confirm the 7-day rental period, certificate-to-minimum-age mapping, independent authorization policy, and shared login page. The SRS describes separate login portals and broader account management and pricing workflows; these are not fully implemented by this frontend task. No payment ledger, full member editing, or ongoing condition audit history is added. Test XAMPP and additional browsers locally before claiming full SRS acceptance.
