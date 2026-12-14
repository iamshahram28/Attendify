<p align="center"><img src="assets/img/logo/attendify-logo.png" alt="Attendify - Where every presence counts" width="420"></p>

# Attendify

A PHP + MySQL student attendance system with three portals: **Administrator**, **Teacher** and **Student**.

**How a school is modelled:** Class -> Class arms (sections) -> Subjects -> one Teacher per subject. A teacher can teach several subjects, even in different classes. Attendance is taken **per subject, per day** by that subject's teacher.

## Features
- **Administrator** - classes, class arms, subjects (each with its teacher), teachers, students (one by one or **CSV import**), session & term (one active at a time), temporary-password reset, own email/password, and a **System Check** page that reports problems in plain language.
- **Teacher** - sees only their own subjects: student list, take attendance (correctable the same day), view a subject's attendance on a date, view one student's attendance, download today's report as CSV.
- **Student** - dashboard with overall rate and a per-subject breakdown, plus a history filterable by subject and date.
- Forgot-password with one-time expiring links (Administrator and Teacher); students ask an administrator.

## Requirements
PHP 7.3 or newer (8.x is fine) with `mysqli`, and MySQL 5.7+ / MariaDB 10.3+ (InnoDB). XAMPP satisfies all of this.

## Installation (XAMPP, about 5 minutes)
1. Start **Apache** and **MySQL** in XAMPP.
2. Copy this folder to `C:\xampp\htdocs\attendify` (so `index.php` sits directly inside `attendify`).
3. In phpMyAdmin create an empty database named **`attendancemsystem`**, select it, open **Import** and import `database/attendancemsystem.sql`.
4. Copy `Includes/config.sample.php` to **`Includes/config.php`**. On XAMPP no edits are needed except `APP_TIMEZONE` (e.g. `'Asia/Karachi'`) so that "today" is correct.
5. Open `http://localhost/attendify/`. The first time, you are asked to **create the administrator account** (do this straight away on a public server).
6. Sign in and open **System Check** (sidebar -> Account): it tells you if anything needs attention.

`Includes/config.php` is listed in `.gitignore`, so your passwords are never committed to Git.

## Setting up a school (Administrator, in this order)
1. **Session & Term** - create and *Activate* the current one.
2. **Classes**, then **Class Arms** (sections) for each class.
3. **Teachers** - create the accounts (a temporary password is shown once).
4. **Subjects** - pick class, arm, subject name and its teacher.
5. **Students** - assign each to a class and arm; they take all subjects of that arm. For a batch use **Import Students** (CSV: `firstName, lastName, otherName, admissionNumber`; a sample file can be downloaded on that page). Students sign in with their **admission number**.

## Try it with demo data (optional, never on a real site)
After step 3 of the installation you can also import `database/demo_data.sql`. It adds sample classes, subjects, teachers and students with publicly known passwords:

| Role | Login | Password |
|---|---|---|
| Administrator | `admin@mail.com` | `Password@123` |
| Teacher | `teacher@mail.com` | `pass123` |
| Student | `AMS110` | `12345` |

(With demo data imported, the first-run setup page is skipped because an administrator already exists.)

## Upgrading an older database
If you already use the previous version (one teacher per arm) and want to keep your data, **back it up**, then run `database/upgrade_to_subjects.sql` once in phpMyAdmin. Every existing teacher gets a starter subject called "General" in their arm (rename it on the Subjects page). The program shows a clear message if the database still needs this step.

## Going live (free PHP host such as InfinityFree)
1. Create a MySQL database in the host panel and import `database/attendancemsystem.sql`.
2. On your computer copy `Includes/config.sample.php` to `Includes/config.php` and enter the host's database name/user/password/hostname, your time zone and `MAIL_FROM`.
3. Upload everything **except** the `database/` folder and `README.md` (use FTP; include the hidden `.htaccess` files), and enable HTTPS.
4. Open the site, create the administrator, and run **System Check**.

The reset link is shown on screen only for requests from the server itself (localhost). On a live site it is sent by email, and free hosts usually have no email: the administrator resets passwords instead.

## Security notes
- Prepared statements everywhere, bcrypt passwords, CSRF tokens on every form and action link, HTML-escaped output.
- Role is enforced on every page (case-insensitive, deny by default); deleted accounts are signed out immediately.
- 30-minute inactivity timeout, HttpOnly/SameSite cookies, `no-store` caching on signed-in pages.
- Failed logins and reset requests are limited to 5 per 15 minutes per account from one IP (and 40 per IP), so one mistyped password cannot lock out a school sharing a network.
- `Includes/` and `database/` are blocked from direct web access by `.htaccess` (Apache); folder listings are hidden with blank `index.html` files.
- Foreign keys and unique keys keep the data consistent (a subject with attendance, or a teacher who still has subjects, cannot be deleted; deleting a student removes their attendance).

## Project structure
```
index.php  setup.php  forgotPassword.php  resetPassword.php   public pages
Admin/  ClassTeacher/  Student/                               the three portals
Includes/   config.sample.php  dbcon.php  helpers.php  session.php  changepw.php
assets/     css/attendify.css, js/app.js, img/logo (logo, mark, favicons)
database/   attendancemsystem.sql (clean install)  demo_data.sql  upgrade_to_subjects.sql
vendor/     bootstrap, jquery, fontawesome, datatables
```

## Branding
The Attendify logo appears on the sign-in / setup / reset pages, in every sidebar (the "A" mark when collapsed), as favicon and touch icon, in page titles, footers, emails and the CSV export name. The wording lives in `APP_NAME` / `APP_TAGLINE` in the config file.
