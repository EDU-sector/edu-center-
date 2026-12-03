# EduTricity 🎓

**Education Discovery and Comparison Platform**

EduTricity is a collaborative project to help students discover, explore, and compare educational institutions across Chandigarh, Mohali (SAS Nagar), and Panchkula.

## Objectives

- Discover schools, colleges, universities, coaching institutes, and skill-development institutes.
- Search and filter institutions by location and category.
- Compare institutions using available course, fee, and general institutional information.
- Explore institutions through a clean, searchable landing page.
- Allow users to suggest missing institutions.

## Technology Stack

| Component | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Database | MySQL |
| Rendering model | DOM-based server-rendered pages |
| Collaboration | Git and GitHub |

## Architecture

The project uses a straightforward PHP + MySQL architecture:

- PHP handles page rendering and backend logic.
- MySQL stores institutions, categories, locations, and suggestions.
- HTML + CSS render the user interface.
- JavaScript adds lightweight frontend interactivity.

See [`docs/architecture.md`](docs/architecture.md) for the full architecture overview.

## Project Structure

```text
project/
├── config/
│   └── database.php
├── database/
│   └── schema.sql
├── includes/
│   ├── header.php
│   └── footer.php
├── assets/
│   ├── css/
│   └── js/
├── index.php
├── process-suggestion.php
├── README.md
├── docs/
│   └── architecture.md
└── .gitignore
```

## Local setup (XAMPP / Windows)

1. In the XAMPP control panel start only **MySQL** (Apache is not needed) (this project uses port `3307`).
2. Copy `.env.example` to `.env` and adjust if your MySQL settings differ (`.env` is git-ignored and never committed).
3. Run the site from the project folder:

   ```powershell
   C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
   ```

4. One-time database upgrade for sign-in and archiving (safe to re-run, never deletes data):

   ```powershell
   C:\xampp\php\php.exe scripts\migrate.php
   C:\xampp\php\php.exe scripts\create-admin.php admin
   ```

5. Open <http://127.0.0.1:8000/>. Administrators sign in at `/login.php`.

`php scripts/dump-schema.php` prints the real structure of the connected database (tables, columns, row counts).

## Pages

| URL | Purpose |
|---|---|
| `/index.php` | Directory, search (name, city, category, programme), category and location filters |
| `/institution.php?id=N` | Institution profile: overview, NIRF/profile data, programmes, placements, photos |
| `/compare.php?ids[]=1&ids[]=2` | Side-by-side comparison of up to three user-selected institutions |
| `/login.php`, `/logout.php` | Administrator sign-in / sign-out |
| `/admin/` | Admin only: add, edit and archive institutions; review suggestions |

## Current Status

The project is currently focused on:
- institution discovery
- institutional search/filtering
- PHP + MySQL-backed data flow
- suggestion submission handling
- comparison-focused landing page experience

This project does not include a chatbot or AI service in the current stack.

## Accounts & admin (update)

- Visitors can browse, search and compare without an account. **Sign in / Sign up** (`/login.php`, `/register.php`) is only needed to submit a suggestion.
- Run `php scripts/migrate.php` once to create the `users` table and add `suggestions.user_id`.
- Staff/admin sign-in is separate and not linked publicly: `/admin/login.php` (create an admin with `php scripts/create-admin.php <username>`).
- Internal columns (source notes, confidence flags) and columns with no data (e.g. an empty "Program level") are hidden from visitors.
- `/about.php` is the About us page.

## Institution photos

- One photo per institution is read from `institution_media` (primary image first, then `display_order`).
- Directory cards show the primary image; the detail page shows it as a banner, the rest as "More photographs".
- If an image is missing or fails to load, `public/assets/img/placeholder-campus.svg` is shown.
- Seed the 23 remote image URLs: import `database/edutricity_institution_media_seed.sql` in phpMyAdmin (safe to re-run).
- Run `php scripts/migrate.php` once to add the optional photo-credit column.
- Admins manage photos (upload, add URL, primary, reorder, replace, delete) at `/admin/media.php?id=<institution id>`.
- Uploaded files go to `public/uploads/institutions/` and are git-ignored. On hosts with a temporary disk (e.g. Render free plan) they disappear on redeploy: use a persistent disk or object storage.
