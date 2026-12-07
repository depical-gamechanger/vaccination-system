<?php
/**
 * ============================================================
 *  Authentication & role guards
 * ============================================================
 *  Handles session start, login, registration (parent &
 *  hospital), logout and per-role page protection.
 * ============================================================
 */

require_once __DIR__ . '/helpers.php';

/* Start a hardened session once per request. */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Attempt to authenticate a user with email + password.
 *
 * @param string $email
 * @param string $password
 * @return array<string, mixed>|null the user row on success
 */
function attempt_login(string $email, string $password): ?array
{
    $user = fetch_one(
        'SELECT * FROM users WHERE email = ? LIMIT 1',
        [$email]
    );

    if ($user && password_verify($password, $user['password'])) {
        // Regenerate the session id to prevent session fixation.
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role']    = $user['role'];
        unset($_SESSION['csrf']); // new CSRF token per login
        return $user;
    }
    return null;
}

/**
 * Create a parent account.
 *
 * @param array{name:string,email:string,password:string,phone:string,address:string} $data
 * @return int new user id
 */
function register_parent(array $data): int
{
    execute(
        'INSERT INTO users (role, name, email, password, phone, address) VALUES (?, ?, ?, ?, ?, ?)',
        ['parent', $data['name'], strtolower($data['email']), password_hash($data['password'], PASSWORD_ALGO), $data['phone'], $data['address']]
    );
    return (int) db()->lastInsertId();
}

/**
 * Create a hospital account together with its hospital profile.
 *
 * @param array{name:string,email:string,password:string,phone:string,address:string,location:string,hospital:string} $data
 * @return int new hospital id
 */
function register_hospital(array $data): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO users (role, name, email, password, phone, address) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            'hospital', $data['name'], strtolower($data['email']),
            password_hash($data['password'], PASSWORD_ALGO), $data['phone'], $data['address'],
        ]);
        $userId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO hospitals (user_id, name, address, location, phone, email) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId, $data['hospital'], $data['address'], $data['location'],
            $data['phone'], strtolower($data['email']),
        ]);
        $hospitalId = (int) $pdo->lastInsertId();

        $pdo->commit();
        return $hospitalId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Currently logged-in user row (or null).
 *
 * @return array<string, mixed>|null
 */
function current_user(): ?array
{
    static $cache = null;
    if (isset($_SESSION['user_id']) && $cache === null) {
        $cache = fetch_one('SELECT * FROM users WHERE id = ?', [(int) $_SESSION['user_id']]);
    }
    return $cache;
}

/**
 * Hospital profile row belonging to the logged-in hospital user.
 *
 * @return array<string, mixed>|null
 */
function current_hospital(): ?array
{
    $user = current_user();
    if (!$user || $user['role'] !== 'hospital') {
        return null;
    }
    return fetch_one('SELECT * FROM hospitals WHERE user_id = ?', [(int) $user['id']]);
}

/**
 * Require an authenticated session with one of the given roles.
 *
 * @param string ...$roles e.g. require_role('admin')
 * @return void
 */
function require_role(string ...$roles): void
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please sign in to continue.');
        redirect('/public/login.php');
    }
    if (!in_array($user['role'], $roles, true)) {
        flash('error', 'You do not have permission to open that page.');
        redirect(role_home($user['role']));
    }
}

/**
 * Landing route for each role after login.
 *
 * @param string $role
 * @return string
 */
function role_home(string $role): string
{
    return match ($role) {
        'admin'    => '/public/admin/index.php',
        'parent'   => '/public/parent/index.php',
        'hospital' => '/public/hospital/index.php',
        default    => '/public/index.php',
    };
}

/**
 * Destroy the session completely (logout).
 *
 * @return void
 */
function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/* Load the shared view layer (public + dashboard layouts). */
require_once __DIR__ . "/layout.php";
