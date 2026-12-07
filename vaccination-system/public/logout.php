<?php
/**
 * ============================================================
 *  Logout - destroys the session and returns to the website
 * ============================================================
 */

require_once __DIR__ . '/../src/auth.php';

logout();
flash('info', 'You have been signed out safely.');
redirect('/public/login.php');
