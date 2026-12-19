<?php
/**
 * SECRET.AI - Secure Password Reset Confirmation
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$settings = get_website_settings();
$rawToken = isset($_GET['token']) ? trim((string)$_GET['token']) : '';
$resetRow = verify_password_reset_token($rawToken);
$error = '';
$done = false;

if ($resetRow && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $confirm = isset($_POST['password_confirm']) ? (string)$_POST['password_confirm'] : '';

    if (strlen($password) < 8) {
        $error = 'New password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo = get_db();
        $pdo->beginTransaction();
        try {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id')->execute(array(
                ':hash' => $newHash,
                ':id'   => (int)$resetRow['admin_id'],
            ));
            $pdo->prepare('UPDATE password_resets SET used_at = :now WHERE id = :rid')->execute(array(
                ':now' => gmdate('Y-m-d H:i:s'),
                ':rid' => (int)$resetRow['reset_id'],
            ));
            // Also clear any other unused reset tokens for this account
            $pdo->prepare('DELETE FROM password_resets WHERE admin_id = :aid AND used_at IS NULL')->execute(array(
                ':aid' => (int)$resetRow['admin_id'],
            ));
            $pdo->commit();
            $done = true;
            flash_set('success', 'Your password has been updated. Please sign in with your new password.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('SECRET.AI reset password error: ' . $e->getMessage());
            $error = 'Could not update password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password — <?php echo e((string)$settings['website_name']); ?></title>
    <link rel="icon" type="image/png" href="<?php echo e(asset_url('assets/images/favicon.png')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/admin.css')); ?>">
</head>
<body class="auth-body">
    <div class="auth-bg-glow" aria-hidden="true"></div>
    <main class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="<?php echo e(asset_url((string)$settings['logo_path'])); ?>" alt="<?php echo e((string)$settings['website_name']); ?>" class="auth-logo" onerror="this.src='<?php echo e(asset_url('assets/images/secret-ai-logo.png')); ?>'">
                <span class="badge-gold">Security</span>
            </div>

            <?php if ($done): ?>
                <h1 class="auth-title">Password Updated</h1>
                <p class="auth-subtitle">Your password has been securely updated and hashed.</p>
                <a href="<?php echo e(url('admin/login.php')); ?>" class="btn btn-gold btn-block">Sign In Now</a>
            <?php elseif (!$resetRow): ?>
                <h1 class="auth-title">Link Expired</h1>
                <p class="auth-subtitle">This password reset link is invalid, has already been used, or has expired.</p>
                <a href="<?php echo e(url('admin/forgot-password.php')); ?>" class="btn btn-gold btn-block">Request New Reset Link</a>
            <?php else: ?>
                <h1 class="auth-title">Create New Password</h1>
                <p class="auth-subtitle">Choose a strong new password for account <strong><?php echo e((string)$resetRow['username']); ?></strong>.</p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="post" action="" class="auth-form">
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters">
                            <button type="button" class="pw-toggle" data-target="password">Show</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="password_confirm">Confirm New Password</label>
                        <div class="password-field">
                            <input type="password" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="Re-enter password">
                            <button type="button" class="pw-toggle" data-target="password_confirm">Show</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-gold btn-block">Update Password</button>
                </form>
            <?php endif; ?>

            <div class="auth-links">
                <a href="<?php echo e(url('admin/login.php')); ?>">&larr; Back to login</a>
            </div>
        </div>
    </main>
    <script src="<?php echo e(asset_url('assets/js/admin.js')); ?>" defer></script>
</body>
</html>
