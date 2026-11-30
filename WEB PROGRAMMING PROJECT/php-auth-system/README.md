# Django Girls Sierra Leone: Community Management Platform
DCOMP207 Web Programming, Final Project (extends Assignment 1). Plain PHP + MySQL (PDO). No frameworks.

## Run it (XAMPP)
1. Start **Apache** and **MySQL** in the XAMPP control panel.
2. Copy this folder into `C:\xampp\htdocs\` (keep the name `php-auth-system`).
3. Open **http://localhost/phpmyadmin**, choose **Import**, select `database.sql`, click **Import**.
   (It creates a new database called `community_platform` with sample events, lessons and an admin account.)
4. Edit `includes/config.php` if needed: organisation name, footer details, DB password.
5. Open **http://localhost/php-auth-system/**

**Administrator login:** `admin@djangogirls.sl` / `Admin@1234` (change it after first login).
Anyone who registers is a regular member. Admins can promote others in Admin panel > Members.

## Features (matches the marking criteria)
| Criterion | Where |
|---|---|
| User registration | `register.php` (validation, strength meter, auto sign-in, interests onboarding) |
| Login | `login.php` (hashed passwords, lock after 5 fails, suspended accounts blocked) |
| Member profiles + picture upload | `profile.php`, `profile_edit.php`, `members.php` |
| Logout | `logout.php` (POST + CSRF, session wiped, new session id) |
| Dashboard | `dashboard.php`: stats, training progress, events and lessons matched to interests, forum, mentor |
| Events and workshops | `events.php`, `event.php`: register/cancel, capacity, My events, attendance tracking |
| Resources and learning materials | `resources.php`: filters, search, mark complete (no page reload) |
| Community interaction | `community.php`, `thread.php` (forum), `mentors.php` (mentor requests) |
| Administrative panel | `admin/`: analytics, members, events + attendance, resources, moderation, CSV reports |

## Files
- `includes/` config, bootstrap, database helpers, functions, header, footer, content
- `assets/css/style.css`, `assets/js/app.js`, `assets/img/` logo, `assets/uploads/avatars/` profile pictures
- `database.sql` full schema + sample data (ERD: users, events, event_registrations, resources, resource_progress, threads, posts, mentorships)

## Security
`password_hash` / `password_verify`, prepared statements everywhere, output escaping, CSRF tokens on every form,
session id regeneration, HttpOnly cookies, role checks on every admin page, avatar uploads checked by real
MIME type and image size with random file names and PHP execution disabled in the uploads folder,
CSV exports protected against formula injection.
