<?php
/**
 * ============================================================
 *  Shared helper functions (escaping, flash, CSRF, redirects)
 * ============================================================
 */

require_once __DIR__ . '/db.php';

/**
 * Build a URL for a file inside public/assets (works in sub-folder installs).
 *
 * @param string $path e.g. "css/style.css"
 * @return string
 */
function asset(string $path): string
{
    return APP_URL . '/public/assets/' . ltrim($path, '/');
}

/**
 * HTML-escape any output value (XSS protection).
 *
 * @param mixed $value
 * @return string
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect the browser to a path relative to the app root.
 *
 * @param string $path e.g. "/admin/index.php"
 * @return never
 */
function redirect(string $path): never
{
    $base = defined('APP_URL') ? APP_URL : '';
    header('Location: ' . $base . $path);
    exit;
}

/**
 * Store a one-time flash message (success / error / info).
 *
 * @param string $type
 * @param string $message
 * @return void
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Read and clear every stored flash message.
 *
 * @return array<int, array{type:string,message:string}>
 */
function pull_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * Render all flash messages as styled alert blocks.
 *
 * @return string
 */
function render_flashes(): string
{
    $html = '';
    foreach (pull_flashes() as $item) {
        $type = in_array($item['type'], ['success', 'error', 'info'], true) ? $item['type'] : 'info';
        $svg = match ($type) {
            'success' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>',
            'error'   => '<path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>',
            default   => '<path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25 12 15m0-4.5h.008v.008H12V7.5ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>',
        };
        $html .= '<div class="alert alert-' . $type . '">'
            . '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">' . $svg . '</svg>'
            . '<span>' . e($item['message']) . '</span></div>';
    }
    return $html;
}

/**
 * Issue and validate CSRF tokens for state-changing forms.
 *
 * @param string|null $token token coming from the form (null = issue new)
 * @return bool true when validating and the token matches
 */
function csrf_check(?string $token): bool
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    if ($token === null) {
        return false; // caller only wanted the current token
    }
    return hash_equals($_SESSION['csrf'], $token);
}

/**
 * Hidden input that carries the CSRF token into every POST form.
 *
 * @return string
 */
function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

/**
 * Standard POST guard: validates CSRF, returns true when valid.
 *
 * @return bool
 */
function is_post(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!csrf_check($_POST['csrf'] ?? '')) {
        flash('error', 'Security token expired. Please try again.');
        return false;
    }
    return true;
}

/**
 * Format a SQL date (YYYY-MM-DD) for display: 12 Mar 2026.
 *
 * @param mixed $date
 * @return string
 */
function fmt_date(mixed $date): string
{
    if (empty($date)) {
        return '—';
    }
    $ts = strtotime((string) $date);
    return $ts ? date('d M Y', $ts) : '—';
}

/**
 * Human age from date of birth, e.g. "2y 4m".
 *
 * @param mixed $dob
 * @return string
 */
function age_from(mixed $dob): string
{
    if (empty($dob)) {
        return '—';
    }
    $birth = new DateTime((string) $dob);
    $now   = new DateTime('today');
    if ($birth > $now) {
        return 'Invalid DOB';
    }
    $diff = $birth->diff($now);
    if ($diff->y > 0) {
        return $diff->y . 'y ' . $diff->m . 'm';
    }
    if ($diff->m > 0) {
        return $diff->m . 'm ' . $diff->d . 'd';
    }
    return $diff->d . 'd';
}

/**
 * Age in full months (used against vaccine minimum/maximum age).
 *
 * @param mixed $dob
 * @return int
 */
function age_in_months(mixed $dob): int
{
    if (empty($dob)) {
        return 0;
    }
    $birth = new DateTime((string) $dob);
    return (int) $birth->diff(new DateTime('today'))->m
        + ((int) $birth->diff(new DateTime('today'))->y * 12);
}

/**
 * Return the CSS class for a status badge.
 *
 * @param string $status
 * @return string
 */
function status_badge(string $status): string
{
    return match ($status) {
        'approved', 'vaccinated', 'active', 'available', 'completed' => 'badge-success',
        'pending', 'scheduled', 'upcoming'                          => 'badge-warning',
        'rejected', 'cancelled', 'missed', 'unavailable'            => 'badge-danger',
        default                                                     => 'badge-neutral',
    };
}

/**
 * Read a trimmed string from $_POST (returns '' when missing).
 *
 * @param string $key
 * @return string
 */
function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}
