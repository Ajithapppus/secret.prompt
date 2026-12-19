<?php
/**
 * SECRET.AI - PDO MySQL Connection
 */

function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = defined('DB_HOST') ? DB_HOST : 'localhost';
    $port = defined('DB_PORT') ? DB_PORT : '3306';
    $name = defined('DB_NAME') ? DB_NAME : 'secret_ai';
    $user = defined('DB_USER') ? DB_USER : 'root';
    $pass = defined('DB_PASS') ? DB_PASS : '';
    $charset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $name, $charset);

    $options = array(
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    );

    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}

/**
 * Safely check whether the database is reachable and schema is initialized.
 */
function db_status(): array
{
    try {
        $pdo = get_db();
        $stmt = $pdo->query("SHOW TABLES LIKE 'projects'");
        $hasProjects = (bool)$stmt->fetchColumn();
        $stmt2 = $pdo->query("SHOW TABLES LIKE 'admins'");
        $hasAdmins = (bool)$stmt2->fetchColumn();
        $stmt3 = $pdo->query("SHOW TABLES LIKE 'website_settings'");
        $hasSettings = (bool)$stmt3->fetchColumn();

        if (!$hasProjects || !$hasAdmins || !$hasSettings) {
            return array('connected' => true, 'installed' => false, 'has_admin' => false, 'error' => 'Database tables not initialized.');
        }

        $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        return array('connected' => true, 'installed' => true, 'has_admin' => ($adminCount > 0), 'error' => null);
    } catch (Throwable $e) {
        error_log('SECRET.AI DB error: ' . $e->getMessage());
        return array('connected' => false, 'installed' => false, 'has_admin' => false, 'error' => $e->getMessage());
    }
}
