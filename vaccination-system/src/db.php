<?php
/**
 * ============================================================
 *  Database bootstrap (PDO / MySQL)
 * ============================================================
 *  Provides a single shared PDO connection through db().
 *  All queries in the application go through this handle so
 *  that connections stay consistent and fetches stay safe
 *  (prepared statements only - no string interpolation).
 * ============================================================
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Create / reuse the application PDO connection.
 *
 * @return PDO
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw on errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows as assoc arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
        ]);
    } catch (PDOException $e) {
        // Friendly guidance when the database is not reachable yet.
        http_response_code(500);
        echo '<h2 style="font-family:sans-serif">Database connection failed</h2>'
            . '<p style="font-family:sans-serif">Make sure MySQL is running and the credentials in '
            . '<code>config/config.php</code> are correct, then run '
            . '<a href="/database/install.php">database/install.php</a> once to create tables + demo data.</p>'
            . '<pre style="font-family:sans-serif;background:#f8fafc;padding:12px;border:1px solid #e2e8f0">'
            . htmlspecialchars($e->getMessage()) . '</pre>';
        exit;
    }

    return $pdo;
}

/**
 * Run a prepared SELECT and return every row.
 *
 * @param string $sql
 * @param array  $params
 * @return array<int, array<string, mixed>>
 */
function fetch_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Run a prepared SELECT and return the first row (or null).
 *
 * @param string $sql
 * @param array  $params
 * @return array<string, mixed>|null
 */
function fetch_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/**
 * Run a prepared INSERT / UPDATE / DELETE and return affected rows.
 *
 * @param string $sql
 * @param array  $params
 * @return int
 */
function execute(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Convenience wrapper: return a single scalar value (COUNT, SUM ...).
 *
 * @param string $sql
 * @param array  $params
 * @return mixed
 */
function scalar(string $sql, array $params = []): mixed
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}
