<?php
/**
 * SECRET.AI - JSON login endpoint for the header login panel.
 * GET  -> { loggedIn, csrf }
 * POST -> { ok, redirect | error }   (CSRF + rate limiting, same as login.php)
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(array(
        'loggedIn' => is_admin_logged_in(),
        'csrf'     => csrf_token(),
        'dashboard' => url('admin/index.php'),
    ));
}

if (!csrf_verify()) {
    json_out(array('ok' => false, 'error' => 'Session expired. Please try again.', 'refresh' => true), 403);
}

$state = db_status();
if (!$state['connected'] || !$state['installed'] || !$state['has_admin']) {
    json_out(array('ok' => false, 'error' => 'Database is not set up yet. Run install.php first.'), 503);
}

$username = isset($_POST['username']) ? trim((string)$_POST['username']) : '';
$password = isset($_POST['password']) ? (string)$_POST['password'] : '';

$result = attempt_admin_login($username, $password);
if (!$result['ok']) {
    json_out(array('ok' => false, 'error' => (string)$result['error']), 401);
}

json_out(array('ok' => true, 'redirect' => url('admin/index.php')));
