<?php
/**
 * SECRET.AI - Secure Forgot Password Recovery Request
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (is_admin_logged_in()) {
    redirect('admin/index.php');
}

$settings = get_website_settings();
$submitted = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $identifier = isset($_POST['identifier']) ? trim((string)$_POST['identifier']) : '';

    if ($identifier === '') {
        $error = 'Please enter your admin username or email address.';
    } else {
        try {
            $tokenData = create_password_reset_token($identifier);
            if ($tokenData) {
                send_password_reset_email($tokenData['admin'], $tokenData['token'], $tokenData['minutes']);
            }
            // Always show a generic success message to prevent username/email enumeration
            $submitted = true;
        } catch (Throwable $e) {
            error_log('SECRET.AI forgot password error: ' . $e->getMessage());
            $error = 'Unable to process your request right now. Please try again shortly.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — <?php echo e((string)$settings['website_name']); ?></title>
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
                <a href="<?php echo e(url('')); ?>">
                    <img src="<?php echo e(asset_url((string)$settings['logo_path'])); ?>" alt="<?php echo e((string)$settings['website_name']); ?>" class="auth-logo" onerror="this.src='<?php echo e(asset_url('assets/images/secret-ai-logo.png')); ?>'">
                </a>
                <span class="badge-gold">Recovery</span>
            </div>

            <h1 class="auth-title">Reset Password</h1>
            <p class="auth-subtitle">Enter your admin email or username and we will send a single-use recovery link valid for <?php echo (int)(defined('RESET_TOKEN_MINUTES') ? RESET_TOKEN_MINUTES : 30); ?> minutes.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <?php if ($submitted): ?>
                <div class="alert alert-success">
                    If a matching administrator account exists, a secure password reset link has been sent to its registered email address. Check your inbox and spam folder.
                </div>
                <a href="<?php echo e(url('admin/login.php')); ?>" class="btn btn-gold btn-block">Return to Login</a>
            <?php else: ?>
                <form method="post" action="" class="auth-form">
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label for="identifier">Admin Email or Username</label>
                        <input type="text" id="identifier" name="identifier" required autofocus placeholder="you@yourdomain.com">
                    </div>
                    <button type="submit" class="btn btn-gold btn-block">Send Recovery Link</button>
                </form>
            <?php endif; ?>

            <div class="auth-links">
                <a href="<?php echo e(url('admin/login.php')); ?>">&larr; Back to login</a>
                <a href="<?php echo e(url('')); ?>">Public website</a>
            </div>
        </div>
    </main>
</body>
</html>
