# Visitor Photo Slideshow

A PHP and MySQL website where visitors can upload photos, return later with a unique visitor code, and view approved photos in an automatically advancing public slideshow. Administrators review submissions before public display.

## Technology

- PHP 8.0+ (server-side logic)
- MySQL 5.7+ or MariaDB 10.4+ (data storage)
- HTML5 and CSS3 (pages and styling)
- PHP PDO MySQL and Fileinfo extensions
- No JavaScript, frameworks, Composer packages, or third-party runtime libraries

## Features

- New visitor registration with a cryptographically random visitor code.
- Returning visitor identification using their visitor code and matching name.
- Up to 10 photos per submission; maximum 5 MB per photo.
- JPG/JPEG, PNG, and WEBP validation using server-side MIME and image-content checks.
- Random server-generated image filenames.
- New photos are pending until an administrator approves them.
- Public slideshow displays only approved photos with recorded consent and advances every 5 seconds using an HTML meta refresh (no JavaScript).
- Admin login/logout, dashboard statistics, visitor history, approve/reject/delete actions, and password change.
- CSRF tokens, prepared SQL statements, password hashing, output escaping, and upload-folder script blocking.

## Local setup (XAMPP)

1. Extract the `visitor-photo-slideshow` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`.
4. Import `database.sql`. This creates the `visitor_slideshow` database and its three tables: `visitors`, `admins`, and `photos`.
5. Open `db.php` and confirm the database settings. Defaults are `localhost`, port `3307` (matching the supplied project configuration), database `visitor_slideshow`, user `root`, and a blank password. If your XAMPP MySQL port is `3306`, set `DB_PORT` to `3306` or change the default port in `db.php` to `3306`.
6. Confirm the PHP extensions `pdo_mysql` and `fileinfo` are enabled in the PHP configuration used by Apache.
7. Ensure the `uploads` directory is writable by the web server. Keep its `.htaccess` file in place on Apache.
8. Open `http://localhost/visitor-photo-slideshow/`.
9. Open `http://localhost/visitor-photo-slideshow/setup_admin.php` once and create the first admin account. Use a strong password of at least 10 characters. This page disables itself after the first admin is created.
10. Sign in through the **Admin** link, review pending photos, and approve only photos with recorded public-display consent.

## Upload size settings

The application enforces a maximum of 5 MB per photo and 10 photos per request. To permit the maximum request size, configure PHP (in the `php.ini` used by Apache) with values such as:

```ini
upload_max_filesize = 5M
post_max_size = 55M
max_file_uploads = 20
```

Restart Apache after changing `php.ini`. `post_max_size` must be larger than the combined expected upload size plus form data. PHP may reject a request before the application receives the files if server-level limits are lower.

## Database configuration and `.env.example`

`.env.example` contains placeholder names and values only. The project does not include a `.env` parser or external dependency. `db.php` reads environment variables named `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS`; if they are not set, the documented local defaults are used. Do not commit real passwords or production credentials.

## Visitor workflow

- **New visitor:** Enter a name, leave the existing visitor code blank, select one or more photos, tick the public-display consent checkbox, and submit. Save the generated visitor code shown after a successful upload.
- **Returning visitor:** Enter the same name and existing visitor code, select photos, tick consent, and submit. The photos are linked to the original visitor record.
- **Review:** New photos remain pending. The administrator can approve, reject, or delete them.
- **Public display:** Only photos with both `status = approved` and `consent_given = 1` appear on the home page and slideshow.

## Existing database upgrade

For a database created from an older version of this project, first back it up. Review `upgrade_database.sql` and run it only if the existing `photos` table does not already contain `consent_given` and `consent_at`. Do not run it repeatedly: the `ADD COLUMN` statements are not idempotent. For a fresh installation, import `database.sql` instead.

## Main project structure

```text
visitor-photo-slideshow/
├── assets/css/style.css
├── uploads/                 # Uploaded images; keep .htaccess and index.html
├── admin.php
├── change_password.php
├── database.sql
├── db.php
├── index.php
├── login.php
├── logout.php
├── setup_admin.php
├── slideshow.php
├── upload.php
├── .env.example
├── README.md
├── ASSUMPTIONS.md
├── AI_LOG.md
├── ARCHITECTURE.md
└── TESTING.md
```

## Security and deployment notes

This project is prepared for local academic/demo use. Before public internet deployment, use HTTPS, a dedicated least-privilege database account, secure backups, appropriate retention/removal procedures, and production-grade server configuration. Do not expose `setup_admin.php` after initial setup (it is application-disabled once an admin exists). Keep uploaded files unexecutable and do not place secrets in GitHub.
