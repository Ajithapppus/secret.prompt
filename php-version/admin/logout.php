<?php
/**
 * SECRET.AI - Admin Logout Handler
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    logout_admin();
    start_secure_session();
    flash_set('success', 'You have been signed out safely.');
}

redirect('admin/login.php');
