# Visitor Photo Slideshow — PHP & MySQL

A visitor photo submission website with an administrator approval dashboard and a public gallery.

## Technology
- PHP (native PHP, PDO)
- MySQL
- HTML5
- CSS3
- No JavaScript, frameworks, or external backend services

## Features
- Visitor photo upload with title and optional visitor name
- JPG, PNG, and WEBP validation; maximum upload size 5 MB
- New uploads are saved as **pending**
- First administrator can be created through a one-time setup page
- Admin login uses PHP password hashing and verification
- Admin can approve pending photos or delete photos
- Only approved photos appear on the public slideshow
- Responsive layout and separate CSS file
- Prepared SQL statements and CSRF protection on forms

## Run with XAMPP
1. Copy the `visitor-photo-slideshow` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database.sql` using the **Import** tab. It creates the `visitor_slideshow` database and tables.
5. Open `db.php` and update the MySQL username/password if your setup differs from XAMPP defaults.
6. Make sure the `uploads` folder is writable by PHP.
7. Visit `http://localhost/visitor-photo-slideshow/`.
8. Open `http://localhost/visitor-photo-slideshow/setup_admin.php` once and create the first admin account. Use a strong password of at least 10 characters. The setup page disables itself after the first admin is created.
9. Sign in from the **Admin** link. Review pending uploads and approve or delete them.

## Main pages
- `index.php` — home page
- `upload.php` — visitor photo submission
- `slideshow.php` — public approved-photo gallery
- `login.php` — administrator login
- `admin.php` — admin dashboard
- `setup_admin.php` — one-time first admin creation
- `db.php` — database connection and shared helper functions
- `database.sql` — database schema
- `assets/css/style.css` — all styling
- `uploads/` — uploaded image files

## Notes
- This is a gallery grid rather than an automatically advancing timed slideshow, because the project requirement prohibits JavaScript. Visitors can browse all approved photos on the slideshow page.
- For a live production deployment, use HTTPS, configure PHP upload limits, back up the database and uploads folder, and consider adding rate limiting and moderation/reporting procedures.
