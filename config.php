<?php
// ---- Ocean_Education configuration ----
// Default values are for local XAMPP. On the live server create "config.local.php"
// (copy config.local.example.php) with the live DB details. That file is NOT in git.
$cfg = [
    'DB_HOST' => 'localhost',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    'DB_NAME' => 'ocean_education',
    'APP_DEBUG' => true,
];
if (is_file(__DIR__ . '/config.local.php')) {
    $cfg = array_merge($cfg, require __DIR__ . '/config.local.php');
}
foreach ($cfg as $k => $v) define($k, $v);

define('APP_NAME', 'Ocean Education');
date_default_timezone_set('Asia/Kolkata');

// Hide PHP errors from visitors on live (they still go to the server error log)
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);
