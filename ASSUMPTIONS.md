# ASSUMPTIONS

This document records the assumptions used while reviewing and correcting the supplied project. Items below are project decisions, not claims about external hosting environments.

1. The project is a local academic/demo website named **Visitor Photo Slideshow**; the visible site branding is **Visitor Photo Slideshow**.
2. PHP 8 or later, MySQL/MariaDB, PDO MySQL, and PHP Fileinfo are available on the target server.
3. The database is named `visitor_slideshow` and contains `visitors`, `admins`, and `photos` tables as defined in `database.sql`.
4. The primary key of `visitors` is `visitors.id`; `photos.visitor_id` references that column.
5. A visitor is identified by a randomly generated 24-character uppercase hexadecimal code and their name. The code is a credential-like identifier and should be kept private.
6. A visitor may upload up to 10 image files in one submission. Each file must be at most 5 MiB and be a valid JPEG, PNG, or WEBP image.
7. Photos are private/pending until an administrator approves them. Public display requires both explicit consent (`consent_given = 1`) and approved status.
8. The visitor's name is stored with each photo as a fallback display value; normal visitor history uses the linked visitor row.
9. An administrator account is created once through `setup_admin.php`; password hashes are stored, never plaintext passwords.
10. The project uses PHP meta refresh for the 5-second slideshow rotation because JavaScript is prohibited.
11. The default local database settings are `localhost:3307`, database `visitor_slideshow`, user `root`, and blank password. Installations using the standard XAMPP port `3306` must change the port setting to match XAMPP.
12. `.env.example` is a placeholder reference only. No dotenv package or `.env` file parser is included. `db.php` reads operating-system/server environment variables and falls back to local defaults.
13. PHP upload limits must permit the intended upload volume. A `post_max_size` of approximately 55 MiB or higher is needed for ten files at the per-file maximum plus request overhead.
14. The server must allow PHP to write into `uploads/`; Apache should honor the supplied `.htaccess` protection.
15. Visitor deletion and automatic retention/expiry are outside the current feature scope.
16. The project does not include email verification, visitor accounts/passwords, image editing, image moderation automation, or cloud storage.
17. AI_LOG.md reconstructs the six development prompt stages from the project files and available conversation context. It is not a verbatim transcript of all six original prompts because the full original prompt text was not present in the supplied ZIP.
