# Content Management System (CMS)

A PHP-based CMS with role-based access, WYSIWYG editing, version control, and SEO optimization.

## Features

- **Admin & Editor Roles** – Admins manage users; editors manage content
- **Blog Posts** – Create, edit, publish, archive posts with rich-text editor
- **Categories** – Organize posts into categories with slugs
- **Media Uploads** – Upload images/PDFs with media library picker
- **TinyMCE WYSIWYG Editor** – Rich text editing with formatting tools
- **Version Control** – Auto-saves versions on edit, restore any revision
- **SEO Optimized** – Meta title, meta description, friendly URL slugs, .htaccess rewrites

## Requirements

- PHP 8.0+
- MySQL 5.7+
- Apache with mod_rewrite (for SEO URLs)

## Setup

1. Place `task2` folder in your web server root (e.g., `htdocs/`)
2. Edit `config/database.php` with your DB credentials
3. Open `http://localhost/task2/install.php` in your browser
4. Login at `http://localhost/task2/admin/login.php`
   - **Username:** `admin`
   - **Password:** `admin123`
5. **Delete `install.php`** after setup

## File Structure

```
task2/
├── config/database.php       # Database configuration
├── includes/
│   ├── auth.php              # Authentication helpers
│   └── functions.php         # Utility functions
├── admin/
│   ├── login.php             # Admin login
│   ├── index.php             # Dashboard
│   ├── sidebar.php           # Navigation sidebar
│   ├── posts.php             # Post listing
│   ├── post-edit.php         # Post editor (TinyMCE)
│   ├── categories.php        # Category management
│   ├── media.php             # Media uploads
│   ├── users.php             # User management (admin only)
│   └── versions.php          # Version history & restore
├── assets/css/
│   ├── admin.css             # Admin panel styles
│   └── style.css             # Public front-end styles
├── uploads/                  # Media upload directory
├── index.php                 # Public front-end (router)
├── .htaccess                 # SEO-friendly URL rewrites
└── install.php               # One-time DB installer
```

## Database Tables

| Table | Purpose |
|-------|---------|
| `users` | Admin/editor accounts with hashed passwords |
| `categories` | Post categories with slugs |
| `posts` | Blog posts with SEO fields, status, featured image |
| `post_versions` | Content revision history for version control |
| `media` | Uploaded file metadata |
