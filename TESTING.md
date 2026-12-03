# TESTING REPORT

## Test environment and scope

- Source package: supplied `visitor-photo-slideshow (2).zip`.
- Static review runtime: PHP 8.4.24 CLI.
- PHP Fileinfo: available.
- PDO core: available.
- PDO MySQL (`pdo_mysql`): **not available** in the review runtime.
- MySQL/MariaDB server/client: **not available** in the review runtime.
- Therefore PHP syntax and source-level checks were run, but database-backed browser integration tests could not be completed here.

## Static checks performed

| Check | Result | Notes |
|---|---|---|
| PHP syntax lint for all 9 PHP files | PASS | `php -l` reported no syntax errors in `admin.php`, `change_password.php`, `db.php`, `index.php`, `login.php`, `logout.php`, `setup_admin.php`, `slideshow.php`, and `upload.php`. |
| Admin visitor/photo JOIN consistency | PASS after correction | Joins now use `visitors.id = photos.visitor_id`. |
| Visitor primary-key consistency | PASS after correction | Admin queries use `visitors.id`, matching `database.sql` and `upload.php`. |
| Database port configurability | PASS at source level | `DB_PORT` environment variable supported; default is 3306. Connection itself not run because `pdo_mysql` is absent. |
| Transaction boundary for new visitor uploads | PASS at source level | Visitor creation and photo inserts are now inside one transaction. |
| Error output escaping | PASS at source level | Upload errors are escaped when rendered. |
| No JavaScript in application source | PASS by source review | Automatic slideshow uses HTML meta refresh. |

## Requested scenario matrix

The following scenarios are required for final local verification. Since no MySQL server/PDO MySQL driver or browser/XAMPP instance was available in this review environment, they are marked **NOT RUN** rather than falsely marked passed.

| # | Scenario | Expected result | Status |
|---:|---|---|---|
| 1 | New visitor registration | A visitor row is created; photos are saved as pending; a unique visitor code is displayed only after successful commit. | NOT RUN — requires XAMPP/MySQL and browser |
| 2 | Existing visitor identification | Correct name + code links new photos to the existing visitor; wrong code/name is rejected. | NOT RUN — requires MySQL/browser |
| 3 | Multiple photo uploads | Up to 10 valid images, each at most 5 MiB, are saved and recorded. | NOT RUN — requires browser upload and MySQL |
| 4 | Invalid file upload | Non-image or unsupported file content is rejected; no photo record/file is published. | NOT RUN — requires browser upload and MySQL |
| 5 | Large file upload | A file larger than 5 MiB is rejected; PHP server limits are configured high enough for application validation to receive the request. | NOT RUN — requires PHP upload configuration and browser |
| 6 | Slideshow automatic photo changing | Only approved + consented images appear; active image changes every five seconds. | NOT RUN — requires database and browser timing check |
| 7 | Admin login and logout | Valid credentials create an admin session; invalid credentials fail; logout destroys the session. | NOT RUN — requires MySQL/browser |
| 8 | Photo approval and rejection | Admin can approve consented photos and reject submissions; rejected/pending photos remain absent from public slideshow. | NOT RUN — requires MySQL/browser |
| 9 | Returning visitor previous photos | Dashboard groups all photos under the correct visitor record. | NOT RUN — requires MySQL/browser |
| 10 | Multiple visitors uploading at the same time | Concurrent submissions create separate visitor/photo rows and unique codes without cross-linking. | NOT RUN — requires concurrent browser clients and MySQL |

## How to run the integration tests locally

1. Follow the XAMPP setup in `README.md`; import `database.sql` into a clean test database.
2. Confirm `pdo_mysql` and `fileinfo` are enabled for Apache's PHP and confirm `db.php` points to the correct MySQL port.
3. Configure `upload_max_filesize = 5M` and `post_max_size = 55M` or higher in the Apache `php.ini`, then restart Apache.
4. Create a test admin through `setup_admin.php` and sign in.
5. Use disposable test images and test visitor names/codes. Do not use private personal photos for testing.
6. Run scenarios 1–9 individually, checking both the browser result and corresponding `visitors`/`photos` rows in phpMyAdmin.
7. For scenario 10, use two separate browser sessions (for example, normal and private windows) and submit different visitor names/photos at nearly the same time. Verify distinct visitor IDs/codes and correct photo-to-visitor links.
8. Record the actual date, browser/PHP/MySQL versions, observed results, and any defects below. Change a scenario to PASS only after observing it work.

## Local test execution record

- Static PHP lint: completed successfully for all nine PHP files.
- Live MySQL connection: not run; `pdo_mysql` is not installed in the review runtime.
- Ten browser/database scenarios: not run in this environment.
