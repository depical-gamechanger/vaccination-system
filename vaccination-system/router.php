<?php
/**
 * Router for PHP built-in server (development only).
 * Blocks direct web access to private folders while still
 * allowing /database/install.php to run once.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

/* Deny config/ and src/ (no secrets or code should be web-visible). */
if (preg_match('#^/(config|src)/#', $uri)) {
    http_response_code(403);
    header('Content-Type: text/plain');
    echo 'Forbidden';
    return true;
}

/* Serve existing files (css, js, images) directly. */
if ($uri !== '/' && is_file(__DIR__ . $uri)) {
    return false;
}

/* Default entry: landing page. */
if ($uri === '/') {
    require __DIR__ . '/public/index.php';
    return true;
}

return false; // let the built-in server handle the rest (404 etc.)
