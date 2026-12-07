<?php
/**
 * ============================================================
 *  Vaccination Management System - Global Configuration
 * ============================================================
 *  Central configuration for database credentials, application
 *  paths and session behaviour. Edit the DB block below when
 *  deploying on a different machine (e.g. XAMPP default root).
 * ============================================================
 */

/* ---------- Database credentials (MySQL / MariaDB) ----------
 * Defaults below match a STOCK XAMPP install (user "root",
 * empty password). Change them only if your MySQL uses a
 * different account, or override via environment variables
 * VMS_DB_HOST / VMS_DB_PORT / VMS_DB_NAME / VMS_DB_USER / VMS_DB_PASS.
 * Import database/vaccination_db_import.sql in phpMyAdmin first. */
define('DB_HOST', getenv('VMS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('VMS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('VMS_DB_NAME') ?: 'vaccination_db');
define('DB_USER', getenv('VMS_DB_USER') ?: 'root');
define('DB_PASS', getenv('VMS_DB_PASS') !== false ? getenv('VMS_DB_PASS') : '');

/* ---------- Application settings ---------- */
define('APP_NAME', 'VaxiCare');
define('APP_TAGLINE', 'Vaccination Management System');

/* Base URL of the project when running from the document root.
 * Works for both  http://host/  and  http://host/sub-folder/  installs. */
$scriptPath = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
$baseUrl    = $scriptPath;
if (preg_match('#^(.*?)/(public|database)/#', $scriptPath, $m)) {
    $baseUrl = rtrim($m[1], '/');            // sub-folder install: /project
} elseif (preg_match('#^(public|database)/#', $scriptPath)) {
    $baseUrl = '';                          // CLI / document-root install
}
define('APP_URL', $baseUrl);

/* ---------- Session behaviour ---------- */
define('SESSION_LIFETIME', 60 * 60 * 8); // 8 hours of inactivity

/* ---------- Password hashing ---------- */
define('PASSWORD_ALGO', PASSWORD_DEFAULT);
