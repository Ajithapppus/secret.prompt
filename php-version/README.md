# SECRET.AI — Luxury AI Before & After Image Showcase

A full-stack **PHP + MySQL** portfolio website crafted in a **Deep Black (`#080808`) & Metallic Gold (`#D4AF37`)** luxury theme, designed for GoDaddy cPanel hosting.

---

## Features Included

- **Interactive Before & After Comparison Slider**
  - Smooth GPU-accelerated `clip-path` comparison (both images keep exact dimensions and alignment with zero distortion).
  - Works with mouse drag, mobile touch gestures, keyboard arrow keys (`Left`/`Right`, `Home`/`End`), and quick `After` / `50/50` / `Before` buttons.
- **Dynamic Unlimited Number Navigation**
  - Contiguous sequential buttons (`01 | 02 | 03 | ...`) generated directly from published MySQL records.
  - Previous/Next controls, thumbnail strip, gold active indicator, and shareable `#project-01` hash links.
- **AI Prompt Display & One-Click Copy**
  - Displays the exact prompt below each comparison with clipboard copy + toast confirmation (with fallback for non-HTTPS local testing).
- **Secure Admin Authentication**
  - `password_hash()` / `password_verify()` with automatic rehash.
  - CSRF tokens on every POST form and AJAX action.
  - Brute-force login throttling (`login_attempts` table).
  - Hardened PHP sessions (`HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, idle timeout, ID regeneration).
  - Secure email-based Forgot Password / Reset Password flow with single-use SHA-256-hashed expiring tokens.
- **Complete Admin Dashboard (`/admin/`)**
  - **Add New Project** (side-by-side Before/After drag-and-drop upload previews).
  - **Manage Projects** (edit details, replace Before/After images, publish/unpublish toggle, drag-and-drop or arrow reordering with automatic sequential numbering, safe deletion).
  - **Logo Settings** (live header preview, upload PNG/JPG/WEBP/sanitized SVG, reset to default gold emblem).
  - **Website Settings** (name, tagline, Instagram URL, WhatsApp number + greeting message, contact info, hero/about copy).
  - **Security Settings** (update recovery email & password).
- **Instagram & WhatsApp Integrations**
  - Instagram redirect button + Copy Profile Link button.
  - Floating WhatsApp Click-to-Chat (`https://wa.me/<number>`) button across the public site.
- **Hardened File Uploads**
  - Server-side MIME inspection (`finfo`), `getimagesize()` check for raster images, SVG sanitization, randomized filenames, and `uploads/.htaccess` blocking script execution.

---

## Project Structure

```text
SECRET.AI/
├── index.php                  # Public showcase homepage
├── install.php                # One-time setup & admin account creator (delete after use)
├── .htaccess                  # Security headers, directory protection, caching
├── api/
│   └── projects.php           # Public JSON API for published projects
├── admin/
│   ├── index.php              # Admin dashboard UI
│   ├── actions.php            # Authenticated CRUD/upload/settings controller
│   ├── login.php              # Admin login page
│   ├── logout.php             # CSRF-protected logout handler
│   ├── forgot-password.php    # Password recovery request
│   └── reset-password.php     # Token-verified password reset
├── config/
│   ├── config.php             # Active DB/mail/security configuration
│   └── config.sample.php      # Reference configuration template
├── database/
│   └── schema.sql             # MySQL schema + default settings + 6 sample projects
├── includes/
│   ├── bootstrap.php          # App bootstrap
│   ├── db.php                 # PDO MySQL connection
│   ├── auth.php               # Sessions, login throttling, reset tokens
│   ├── csrf.php               # CSRF token helpers
│   ├── upload.php             # Secure image & SVG upload handler
│   ├── projects.php           # Project queries & sequential renumbering
│   ├── settings.php           # Website settings repository
│   └── helpers.php            # Escaping, URL, WhatsApp & flash helpers
├── assets/
│   ├── css/style.css          # Public Black & Gold theme
│   ├── css/admin.css          # Admin Black & Gold theme
│   ├── js/showcase.js         # Interactive slider, navigation & copy logic
│   ├── js/admin.js            # Dashboard previews, edit modal & drag reorder
│   └── images/
│       ├── logo.svg           # Default SECRET.AI emblem logo
│       └── favicon.svg        # Favicon
└── uploads/
    ├── .htaccess              # Disables PHP execution inside uploads/
    ├── projects/              # Seed + uploaded Before/After images
    └── logo/                  # Uploaded custom logos
```

---

## GoDaddy cPanel Deployment Guide

### 1. Create MySQL Database in cPanel
1. Log in to **GoDaddy cPanel → MySQL Databases**.
2. Create a new database (e.g. `cpaneluser_secretai`).
3. Create a new MySQL user with a strong password and assign **ALL PRIVILEGES** to the database.

### 2. Configure Database Credentials
Edit `config/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'cpaneluser_secretai');
define('DB_USER', 'cpaneluser_dbuser');
define('DB_PASS', 'YOUR_STRONG_PASSWORD');
define('MAIL_FROM', 'noreply@yourdomain.com');
```
*(Leave `APP_BASE_URL` empty for automatic detection, whether installed in `public_html/` or a subfolder.)*

### 3. Upload Files
Upload all files (including `.htaccess` files — enable **Show Hidden Files** in File Manager) to `public_html/` (or your chosen subfolder).

Ensure writable permissions on:
- `uploads/` (`755`)
- `uploads/projects/` (`755`)
- `uploads/logo/` (`755`)

### 4. Run the One-Time Installer
Open `https://yourdomain.com/install.php` in your browser:
- Automatically imports `database/schema.sql` (creates all 5 tables, default settings, and 6 starter showcase projects).
- Lets you create your encrypted admin username, email, and password.
- Automatically locks itself once an admin account exists.

*(Alternative: import `database/schema.sql` via phpMyAdmin first, then visit `install.php` to create your admin account.)*

### 5. Post-Install Security Checklist
1. **Delete `install.php`** from `public_html/` after creating your admin account.
2. Enable **HTTPS / SSL** in cPanel and uncomment the 2 HTTPS redirect lines in `.htaccess`.
3. Log in at `https://yourdomain.com/admin/login.php` and update:
   - Your **Instagram Profile URL**
   - Your **WhatsApp Number** (with country code, digits only)
   - Your **Custom Logo** (if replacing the included gold emblem)
   - Your **Contact Email**, **Phone**, and **Location**
4. Replace or add your own AI-transformed Before & After images anytime from **Admin Dashboard → Add New Project / Manage Projects**.

---

## Requirements

- **PHP 7.4 or higher** (PHP 8.0 / 8.1 / 8.2 / 8.3 fully supported)
- PHP extensions: `pdo_mysql`, `fileinfo`, `gd` (enabled by default on GoDaddy cPanel)
- **MySQL 5.7+** / **MySQL 8.0+** / **MariaDB 10.3+**
- Apache with `mod_rewrite` and `mod_headers` (standard on GoDaddy cPanel)
