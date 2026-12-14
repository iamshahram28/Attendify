<?php
/*
 * Central configuration.
 * SETUP: copy this file to  config.php  (same folder) and edit the copy for your server.
 * config.php is ignored by Git, so your real passwords never end up on GitHub.
 * (On XAMPP the defaults below work as they are.)
 */

// ---- Database ----
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'attendancemsystem');

// ---- Application ----
define('APP_NAME', 'Attendify');
define('APP_TAGLINE', 'Where every presence counts');

// Time zone used for "today" and all dates, e.g. 'Asia/Karachi', 'Africa/Nairobi', 'America/New_York'.
// List: https://www.php.net/manual/en/timezones.php
define('APP_TIMEZONE', 'UTC');

// Set to true only while developing: shows PHP errors on screen.
define('APP_DEBUG', false);

// Auto-logout after this many seconds of inactivity.
define('SESSION_TIMEOUT', 1800); // 30 minutes

// ---- Forgot-password ----
// When true, the reset link is shown on screen instead of being emailed, but ONLY for requests
// coming from the server itself (localhost). Remote visitors never see it, so it is safe to leave on.
define('SHOW_RESET_LINK_ON_SCREEN', true);

// Sender address used for reset emails (needs a working mail()/SMTP setup on the server).
define('MAIL_FROM', 'no-reply@example.com');

// Optional: full base URL of the site, e.g. 'https://myschool.example.com/attendance'.
// Leave empty to detect it automatically.
define('APP_URL', '');
