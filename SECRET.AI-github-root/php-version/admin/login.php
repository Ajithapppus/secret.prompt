<?php
/**
 * SECRET.AI - Secure Admin Login Page
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (is_admin_logged_in()) {
    redirect('admin/index.php');
}

$settings = get_website_settings();
$dbState = db_status();
$error = '';
$usernameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $usernameVal = isset($_POST['username']) ? trim((string)$_POST['username']) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';

    if (!$dbState['connected'] || !$dbState['installed']) {
        $error = 'Database is not initialized yet. Please run install.php first.';
    } else {
        $result = attempt_admin_login($usernameVal, $password);
        if ($result['ok']) {
            flash_set('success', 'Welcome back, ' . (string)$result['admin']['username'] . '!');
            redirect('admin/index.php');
        } else {
            $error = (string)$result['error'];
        }
    }
}

$flashes = flash_pull_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — <?php echo e((string)$settings['website_name']); ?></title>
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
                <span class="badge-gold">Admin Portal</span>
            </div>

            <h1 class="auth-title">Sign In</h1>
            <p class="auth-subtitle">Authenticate to manage Before &amp; After transformations, prompts, logo, and website settings.</p>

            <?php if (!$dbState['connected'] || !$dbState['installed'] || !$dbState['has_admin']): ?>
                <div class="alert alert-warning">
                    First-time setup required. <a href="<?php echo e(url('install.php')); ?>" style="text-decoration:underline;font-weight:600;">Run install.php</a> to initialize your database and create your admin account.
                </div>
            <?php endif; ?>

            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?php echo e($f['type']); ?>"><?php echo e($f['message']); ?></div>
            <?php endforeach; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <form method="post" action="" class="auth-form" autocomplete="on">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" id="username" name="username" required autofocus
                           autocomplete="username"
                           value="<?php echo e($usernameVal); ?>"
                           placeholder="Enter your admin username">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" required
                               autocomplete="current-password"
                               placeholder="Enter your password">
                        <button type="button" class="pw-toggle" data-target="password" aria-label="Show password">Show</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-gold btn-block">Sign In to Dashboard</button>
            </form>

            <div class="auth-links">
                <a href="<?php echo e(url('admin/forgot-password.php')); ?>">Forgot password?</a>
                <a href="<?php echo e(url('')); ?>">&larr; Back to website</a>
            </div>
        </div>
    </main>
    <script src="<?php echo e(asset_url('assets/js/admin.js')); ?>" defer></script>
</body>
</html>
