# Complete VCMS frontend and test rental workflows

Adds Bootstrap 5 PHP views for catalog, login, personal loans/profile, staff checkout/returns, inventory, and dated reports. Enforces role-based routes, session-derived staff IDs, CSRF tokens, and browser validation. Adds fee warnings and confirmation dialogs.

Fixes backend behavior required by these screens: processing-role checks, linked staff identities and independent authorization, transactional checkout validation, unavailable damaged copies, calendar-day late fees, nullable return dates, and session rotation. Adds schema upgrade, reproducible test fixtures, evidence, and assignment report.

Review sql/upgrade_frontend.sql and changed controllers/models before merging. Run migration once against a backed-up development database. PHP pages use .php; CSS and JavaScript use the asset paths requested in the task.

Validation: see docs test evidence and Software Testing report. Tests ran in Linux PHP/MariaDB/Chromium; XAMPP, Safari, and Firefox still need local verification.

Base: develop. Suggested branch: feature/anthony-vcms-ui-testing.
