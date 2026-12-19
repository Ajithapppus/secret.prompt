<?php
/**
 * SECRET.AI - CSRF Token Protection
 */

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token = null): bool
{
    start_secure_session();
    if ($token === null) {
        if (isset($_POST['csrf_token'])) {
            $token = (string)$_POST['csrf_token'];
        } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = (string)$_SERVER['HTTP_X_CSRF_TOKEN'];
        } else {
            $token = '';
        }
    }
    if (empty($_SESSION['csrf_token']) || $token === '') {
        return false;
    }
    return hash_equals((string)$_SESSION['csrf_token'], $token);
}

function require_csrf(): void
{
    if (!csrf_verify()) {
        http_response_code(403);
        die('Invalid or expired security token. Please refresh the page and try again.');
    }
}
