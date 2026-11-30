<?php
/* ------------------------------------------------------------------
   EDIT THE DETAILS BELOW
------------------------------------------------------------------- */

// Your selected Sierra Leonean organisation
define('ORG_NAME',     'Django Girls Sierra Leone');
define('ORG_TAGLINE',  'Helping women in Sierra Leone learn to code, build real projects and grow tech careers together.');
define('ORG_LOCATION', 'Freetown, Sierra Leone');
define('ORG_EMAIL',    'hello@djangogirls.sl');

// Footer: (c) [First Name] [Last Name], [Program], [Semester], [ID], [Year]
define('STUDENT_FIRST_NAME', 'Desmond E.S');
define('STUDENT_LAST_NAME',  'Davies');
define('PROGRAM',            'BSEM');
define('SEMESTER',           'Semester 5');
define('STUDENT_ID',         '905004126');
define('COPYRIGHT_YEAR',     'Year 3');

// Database settings (XAMPP defaults)
define('DB_HOST', 'localhost');
define('DB_NAME', 'community_platform');
define('DB_USER', 'root');
define('DB_PASS', '');

/* ------------------------------------------------------------------
   Do not change anything below this line
------------------------------------------------------------------- */
date_default_timezone_set('Africa/Freetown');

// Pages in /admin need "../" in front of links and assets.
define('BASE', basename(dirname($_SERVER['SCRIPT_FILENAME'])) === 'admin' ? '../' : '');
define('AVATAR_DIR', dirname(__DIR__) . '/assets/uploads/avatars/');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
