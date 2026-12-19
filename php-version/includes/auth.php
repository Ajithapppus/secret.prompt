<?php
/**
 * SECRET.AI - Authentication & Session Management
 */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $name = defined('SESSION_NAME') ? SESSION_NAME : 'SECRETAI_SESS';
    $secure = is_https();

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');

    session_name($name);

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params(array(
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ));
    } else {
        session_set_cookie_params(0, '/; samesite=Lax', '', $secure, true);
    }

    session_start();

    // Idle timeout enforcement
    $timeout = defined('SESSION_IDLE_TIMEOUT') ? (int)SESSION_IDLE_TIMEOUT : 7200;
    if (isset($_SESSION['admin_id']) && isset($_SESSION['last_activity'])) {
        if ((time() - (int)$_SESSION['last_activity']) > $timeout) {
            logout_admin();
            start_secure_session();
            flash_set('warning', 'Your session expired due to inactivity. Please log in again.');
            return;
        }
    }
    $_SESSION['last_activity'] = time();
}

function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['admin_id']) && (int)$_SESSION['admin_id'] > 0;
}

function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }
    return array(
        'id'       => (int)$_SESSION['admin_id'],
        'username' => isset($_SESSION['admin_username']) ? (string)$_SESSION['admin_username'] : '',
        'email'    => isset($_SESSION['admin_email']) ? (string)$_SESSION['admin_email'] : '',
        'role'     => isset($_SESSION['admin_role']) ? (string)$_SESSION['admin_role'] : 'admin',
    );
}

function require_admin(): array
{
    if (!is_admin_logged_in()) {
        flash_set('warning', 'Please sign in to access the admin dashboard.');
        redirect('admin/login.php');
    }
    return current_admin();
}

function login_is_rate_limited(string $username): array
{
    $pdo = get_db();
    $maxAttempts = defined('LOGIN_MAX_ATTEMPTS') ? (int)LOGIN_MAX_ATTEMPTS : 5;
    $lockMinutes = defined('LOGIN_LOCKOUT_MINUTES') ? (int)LOGIN_LOCKOUT_MINUTES : 15;
    $ip = client_ip();
    $since = gmdate('Y-m-d H:i:s', time() - ($lockMinutes * 60));

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts WHERE (ip_address = :ip OR username = :username) AND attempted_at >= :since'
    );
    $stmt->execute(array(
        ':ip'       => $ip,
        ':username' => strtolower(trim($username)),
        ':since'    => $since,
    ));
    $attempts = (int)$stmt->fetchColumn();

    return array(
        'blocked'  => ($attempts >= $maxAttempts),
        'attempts' => $attempts,
        'minutes'  => $lockMinutes,
    );
}

function record_failed_login(string $username): void
{
    $pdo = get_db();
    $stmt = $pdo->prepare('INSERT INTO login_attempts (ip_address, username, attempted_at) VALUES (:ip, :username, :at)');
    $stmt->execute(array(
        ':ip'       => client_ip(),
        ':username' => strtolower(trim($username)),
        ':at'       => gmdate('Y-m-d H:i:s'),
    ));

    // Opportunistic cleanup of old attempts (> 24 hours)
    $cutoff = gmdate('Y-m-d H:i:s', time() - 86400);
    $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < :cutoff')->execute(array(':cutoff' => $cutoff));
}

function clear_login_attempts(string $username): void
{
    $pdo = get_db();
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = :ip OR username = :username');
    $stmt->execute(array(
        ':ip'       => client_ip(),
        ':username' => strtolower(trim($username)),
    ));
}

function attempt_admin_login(string $identifier, string $password): array
{
    $identifier = trim($identifier);
    if ($identifier === '' || $password === '') {
        return array('ok' => false, 'error' => 'Please enter both username and password.');
    }

    $rate = login_is_rate_limited($identifier);
    if ($rate['blocked']) {
        return array(
            'ok'    => false,
            'error' => 'Too many failed attempts. Please wait ' . $rate['minutes'] . ' minutes and try again.',
        );
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT id, username, email, password_hash, role FROM admins WHERE username = :id1 OR email = :id2 LIMIT 1'
    );
    $stmt->execute(array(
        ':id1' => $identifier,
        ':id2' => strtolower($identifier),
    ));
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
        record_failed_login($identifier);
        return array('ok' => false, 'error' => 'Invalid username or password.');
    }

    // Rehash automatically if PHP default algorithm/cost changed
    if (password_needs_rehash((string)$admin['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id')->execute(array(
            ':hash' => $newHash,
            ':id'   => (int)$admin['id'],
        ));
    }

    clear_login_attempts($identifier);

    $pdo->prepare('UPDATE admins SET last_login_at = :now WHERE id = :id')->execute(array(
        ':now' => gmdate('Y-m-d H:i:s'),
        ':id'  => (int)$admin['id'],
    ));

    start_secure_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_username'] = (string)$admin['username'];
    $_SESSION['admin_email'] = (string)$admin['email'];
    $_SESSION['admin_role'] = (string)$admin['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return array('ok' => true, 'admin' => $admin);
}

function logout_admin(): void
{
    start_secure_session();
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    session_destroy();
}

function create_password_reset_token(string $emailOrUsername): ?array
{
    $pdo = get_db();
    $lookup = trim($emailOrUsername);
    if ($lookup === '') {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, username, email FROM admins WHERE email = :v1 OR username = :v2 LIMIT 1');
    $stmt->execute(array(':v1' => strtolower($lookup), ':v2' => $lookup));
    $admin = $stmt->fetch();
    if (!$admin) {
        return null;
    }

    // Invalidate previous unused tokens for this admin
    $pdo->prepare('DELETE FROM password_resets WHERE admin_id = :aid AND used_at IS NULL')->execute(array(
        ':aid' => (int)$admin['id'],
    ));

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $minutes = defined('RESET_TOKEN_MINUTES') ? (int)RESET_TOKEN_MINUTES : 30;
    $expiresAt = gmdate('Y-m-d H:i:s', time() + ($minutes * 60));

    $pdo->prepare(
        'INSERT INTO password_resets (admin_id, token_hash, expires_at, created_at) VALUES (:aid, :hash, :exp, :now)'
    )->execute(array(
        ':aid'  => (int)$admin['id'],
        ':hash' => $tokenHash,
        ':exp'  => $expiresAt,
        ':now'  => gmdate('Y-m-d H:i:s'),
    ));

    return array(
        'admin'      => $admin,
        'token'      => $rawToken,
        'expires_at' => $expiresAt,
        'minutes'    => $minutes,
    );
}

function verify_password_reset_token(string $rawToken): ?array
{
    $rawToken = trim($rawToken);
    if ($rawToken === '' || !ctype_xdigit($rawToken)) {
        return null;
    }

    $pdo = get_db();
    $tokenHash = hash('sha256', $rawToken);
    $stmt = $pdo->prepare(
        'SELECT pr.id AS reset_id, pr.admin_id, pr.expires_at, pr.used_at, a.username, a.email
         FROM password_resets pr
         INNER JOIN admins a ON a.id = pr.admin_id
         WHERE pr.token_hash = :hash
         LIMIT 1'
    );
    $stmt->execute(array(':hash' => $tokenHash));
    $row = $stmt->fetch();

    if (!$row) {
        return null;
    }
    if (!empty($row['used_at'])) {
        return null;
    }
    if (strtotime((string)$row['expires_at'] . ' UTC') < time()) {
        return null;
    }

    return $row;
}

function send_password_reset_email(array $admin, string $rawToken, int $minutes): bool
{
    $resetLink = full_url('admin/reset-password.php?token=' . urlencode($rawToken));
    $fromEmail = defined('MAIL_FROM') ? MAIL_FROM : 'noreply@secretai.studio';
    $fromName = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'SECRET.AI';

    $subject = 'SECRET.AI Admin Password Reset';
    $message = "Hello " . $admin['username'] . ",\r\n\r\n"
             . "We received a request to reset your SECRET.AI admin password.\r\n"
             . "Click the link below within " . $minutes . " minutes to set a new password:\r\n\r\n"
             . $resetLink . "\r\n\r\n"
             . "If you did not request this reset, you can safely ignore this email.\r\n\r\n"
             . "— SECRET.AI Security";

    $headers = array(
        'From: ' . $fromName . ' <' . $fromEmail . '>',
        'Reply-To: ' . $fromEmail,
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: PHP/' . phpversion(),
    );

    return @mail((string)$admin['email'], $subject, $message, implode("\r\n", $headers));
}
