# ScholarLocal

**ScholarLocal: A Web-Based Research Repository with TF-IDF and Cosine Similarity for PUP Institute of Technology Students**

This package is a clean, standalone **HTML, CSS, JavaScript, PHP, and MySQL/SQLite** implementation of ScholarLocal—completely independent of Figma, Next.js, Payload CMS, and Node.js.

## Directory Structure

```text
scholarlocal/
├── index.php                  # Home page (hero search, filters, archive stats)
├── browse.php                 # TF-IDF & Cosine Similarity search + sidebar filters
├── study.php                  # Study details, watermarked PDF.js viewer, download requests
├── account.php                # Student/Faculty profile & download request tracker
├── about.php                  # About PUP ITECH ScholarLocal
├── login.php                  # Student/Faculty login & registration (PUP email + RA 10173)
├── logout.php                 # CSRF-aware session logout
├── 404.php                    # Branded 404 Not Found page
├── admin/
│   ├── index.php              # Admin & Super Admin dashboard (requests, studies, users, settings, audit logs)
│   └── login.php              # Repository staff portal login
├── api/
│   ├── search.php             # JSON TF-IDF search endpoint (with metadata & filters)
│   ├── download-request.php   # Submit & review PDF download requests (with review notes)
│   ├── download-pdf.php       # RBAC-protected PDF download streamer
│   ├── view-pdf.php           # RBAC-protected inline PDF streamer for PDF.js viewer
│   ├── study-save.php         # Admin study create/edit + validated PDF text extraction
│   └── study-action.php       # Admin study status update & deletion endpoint
├── includes/
│   ├── auth.php               # Session, CSRF, RBAC, redirect guard, and audit log helpers
│   ├── db.php                 # PDO database connector (SQLite & MySQL)
│   ├── settings.php           # System settings reader/writer helper
│   ├── tfidf.php              # TF-IDF + Cosine Similarity engine (unigrams + bigrams)
│   ├── pdf_parser.php         # PDF text extraction helper
│   ├── header.php             # Shared header
│   └── footer.php             # Shared footer
├── algo/
│   └── TF-IDF.py              # Standalone Python reference implementation synced with includes/tfidf.php
├── config/
│   └── config.php             # App & database configuration (dynamic BASE_URL)
├── database/
│   ├── schema.mysql.sql       # MySQL / MariaDB schema + idempotent seed data
│   └── schema.sqlite.sql      # SQLite schema + indexes + triggers + seed data (zero-config default)
├── assets/
│   ├── css/style.css          # Responsive PUP ITECH stylesheet
│   ├── js/app.js              # PDF.js viewer controls, filter auto-submit, confirmations
│   └── images/                # Optimized logos & campus hero WebP/JPG
└── uploads/
    └── studies/               # Protected PDF storage (blocked from direct HTTP access)
```

## Quick Setup

### Option 1: Zero-Config SQLite (Default — Local Testing)
1. `config/config.php` defaults `DB_DRIVER` to `'sqlite'`.
2. Deploy `scholarlocal/` to any web root or subfolder (`htdocs/`, `www/`, `public_html/`) or run `php -S localhost:8000`.
3. Open `index.php`—`database/scholarlocal.sqlite` is automatically created and seeded from `database/schema.sqlite.sql`.

### Option 2: MySQL / MariaDB (XAMPP, Laragon, Hostinger, cPanel)
1. Import `database/schema.mysql.sql` into phpMyAdmin or MySQL CLI (`scholarlocal_db`).
2. In `config/config.php` (or via environment variables `SCHOLARLOCAL_DB_DRIVER`, `SCHOLARLOCAL_DB_HOST`, `SCHOLARLOCAL_DB_NAME`, `SCHOLARLOCAL_DB_USER`, `SCHOLARLOCAL_DB_PASS`), change `DB_DRIVER` from `'sqlite'` to `'mysql'` and set your credentials.

## Seed Test Accounts
- **Super Admin** (`/admin/login.php`): `director@pup.edu.ph` / `Admin@2026!`
- **Content Admin** (`/admin/login.php`): `repo.admin@pup.edu.ph` / `Admin@2026!`
- **Faculty** (`/login.php`): `prof.payra@pup.edu.ph` / `Faculty@2026!`
- **Student** (`/login.php`): `juan.delacruz@iskolarngbayan.pup.edu.ph` / `Student@2026!`