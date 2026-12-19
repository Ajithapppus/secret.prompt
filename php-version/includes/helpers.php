<?php
/**
 * SECRET.AI - General Helpers
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    if (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return false;
}

/**
 * Determine base URL path dynamically so app works at domain root OR subfolder.
 * Returns empty string for root (e.g. "") or "/secret-ai" for subfolder.
 */
function base_path(): string
{
    if (defined('APP_BASE_URL') && APP_BASE_URL !== '') {
        $parsed = parse_url(rtrim(APP_BASE_URL, '/'), PHP_URL_PATH);
        return $parsed ? rtrim($parsed, '/') : '';
    }

    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
    $dir = str_replace('\\', '/', dirname($scriptName));

    // If executed from /admin or /api subfolder, step up one level
    $dir = preg_replace('#/(admin|api)$#i', '', rtrim($dir, '/'));
    if ($dir === '/' || $dir === '.' || $dir === '\\') {
        return '';
    }
    return rtrim($dir, '/');
}

function url(string $path = ''): string
{
    $base = base_path();
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $clean;
}

function full_url(string $path = ''): string
{
    if (defined('APP_BASE_URL') && APP_BASE_URL !== '') {
        $root = rtrim(APP_BASE_URL, '/');
        $clean = ltrim($path, '/');
        return $clean === '' ? $root . '/' : $root . '/' . $clean;
    }

    $scheme = is_https() ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    // Sanitize host header to prevent host-header injection in emails
    $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', $host);
    return $scheme . '://' . $host . url($path);
}

/**
 * Return public URL for a stored relative asset path with cache-busting mtime.
 */
function asset_url(string $relativePath): string
{
    $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
    if (preg_match('#^https?://#i', $clean)) {
        return $clean;
    }
    $abs = SECRETAI_ROOT . '/' . $clean;
    $ver = is_file($abs) ? '?v=' . filemtime($abs) : '';
    return url($clean) . $ver;
}

function format_project_number(int $num): string
{
    return $num < 10 ? '0' . $num : (string)$num;
}

function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function json_response(array $data, int $statusCode = 200): void
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function clean_whatsapp_number(string $raw): string
{
    return preg_replace('/\D+/', '', $raw);
}

function whatsapp_url(string $number, string $message = ''): string
{
    $digits = clean_whatsapp_number($number);
    if ($digits === '') {
        return '';
    }
    $url = 'https://wa.me/' . $digits;
    if (trim($message) !== '') {
        $url .= '?text=' . rawurlencode(trim($message));
    }
    return $url;
}

function is_safe_http_url(string $url): bool
{
    $trimmed = trim($url);
    if ($trimmed === '') {
        return false;
    }
    if (!filter_var($trimmed, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string)parse_url($trimmed, PHP_URL_SCHEME));
    return ($scheme === 'https' || $scheme === 'http');
}

function client_ip(): string
{
    if (!empty($_SERVER['REMOTE_ADDR'])) {
        return substr((string)$_SERVER['REMOTE_ADDR'], 0, 45);
    }
    return '0.0.0.0';
}

function str_starts_with_compat(string $haystack, string $needle): bool
{
    if ($needle === '') {
        return true;
    }
    return strncmp($haystack, $needle, strlen($needle)) === 0;
}

function str_truncate(string $text, int $length = 120): string
{
    $text = trim($text);
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text, 'UTF-8') <= $length) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $length, 'UTF-8')) . '...';
    }
    if (strlen($text) <= $length) {
        return $text;
    }
    return rtrim(substr($text, 0, $length)) . '...';
}

/**
 * Flash message helpers (stored in PHP session)
 */
function flash_set(string $type, string $message): void
{
    start_secure_session();
    if (!isset($_SESSION['flash_messages']) || !is_array($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = array();
    }
    $_SESSION['flash_messages'][] = array('type' => $type, 'message' => $message);
}

function flash_pull_all(): array
{
    start_secure_session();
    $msgs = isset($_SESSION['flash_messages']) && is_array($_SESSION['flash_messages'])
        ? $_SESSION['flash_messages']
        : array();
    unset($_SESSION['flash_messages']);
    return $msgs;
}
