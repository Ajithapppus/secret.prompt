<?php
/**
 * SECRET.AI - One-Time Setup & Admin Account Installer
 *
 * Imports database/schema.sql (if tables are missing) and creates the first
 * secure admin account with password_hash(). Automatically locks itself once
 * at least one admin account exists. Delete this file after setup!
 */
require_once __DIR__ . '/includes/bootstrap.php';

$status = db_status();
$errors = array();
$success = false;

// Lock installer immediately once an admin account already exists
if ($status['connected'] && $status['installed'] && $status['has_admin']) {
    $locked = true;
} else {
    $locked = false;
}

if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $username = isset($_POST['username']) ? trim((string)$_POST['username']) : '';
    $email = isset($_POST['email']) ? strtolower(trim((string)$_POST['email'])) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $confirm = isset($_POST['password_confirm']) ? (string)$_POST['password_confirm'] : '';

    if (!$status['connected']) {
        $errors[] = 'Cannot connect to MySQL database. Update config/config.php first.';
    }
    if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3–50 characters (letters, numbers, dot, underscore, hyphen).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid admin email address (used for password recovery).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_db();

            // Run schema SQL if tables don't exist yet
            if (!$status['installed']) {
                $schemaFile = SECRETAI_ROOT . '/database/schema.sql';
                if (!is_file($schemaFile)) {
                    throw new RuntimeException('database/schema.sql is missing.');
                }
                $sql = file_get_contents($schemaFile);
                // Strip SQL line comments (-- ...) safely and execute statements
                $lines = explode("\n", (string)$sql);
                $cleanLines = array();
                foreach ($lines as $line) {
                    $trim = ltrim($line);
                    if (str_starts_with_compat($trim, '--') || $trim === '') {
                        continue;
                    }
                    $cleanLines[] = $line;
                }
                $statements = preg_split('/;\s*(\r?\n|$)/', implode("\n", $cleanLines));
                foreach ($statements as $stmtSql) {
                    $stmtSql = trim($stmtSql);
                    if ($stmtSql !== '') {
                        $pdo->exec($stmtSql);
                    }
                }
            }

            // Double-check no admin was created concurrently
            $count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
            if ($count > 0) {
                $locked = true;
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'INSERT INTO admins (username, email, password_hash, role, created_at) VALUES (:u, :e, :h, :r, :now)'
                );
                $stmt->execute(array(
                    ':u'   => $username,
                    ':e'   => $email,
                    ':h'   => $hash,
                    ':r'   => 'admin',
                    ':now' => gmdate('Y-m-d H:i:s'),
                ));
                $success = true;
                $locked = true;
            }
        } catch (Throwable $e) {
            error_log('SECRET.AI install error: ' . $e->getMessage());
            $errors[] = 'Installation error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Installer — SECRET.AI</title>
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
                <img src="<?php echo e(asset_url('assets/images/secret-ai-logo.png')); ?>" alt="SECRET.AI" class="auth-logo">
                <span class="badge-gold">System Setup</span>
            </div>

            <?php if ($success): ?>
                <h1 class="auth-title">Installation Complete</h1>
                <p class="auth-subtitle">Your database tables, starter showcase projects, and encrypted admin account are ready.</p>
                <div class="alert alert-success">
                    <strong>Security Tip:</strong> Please delete <code>install.php</code> from your GoDaddy cPanel File Manager after signing in.
                </div>
                <div class="auth-actions-row">
                    <a href="<?php echo e(url('admin/login.php')); ?>" class="btn btn-gold btn-block">Go to Admin Login</a>
                    <a href="<?php echo e(url('')); ?>" class="btn btn-outline btn-block">View Public Showcase</a>
                </div>
            <?php elseif ($locked): ?>
                <h1 class="auth-title">Already Installed</h1>
                <p class="auth-subtitle">SECRET.AI already has an administrator account configured. For security, this installer is locked.</p>
                <div class="alert alert-warning">
                    Remove <code>install.php</code> from your server to keep your deployment clean.
                </div>
                <div class="auth-actions-row">
                    <a href="<?php echo e(url('admin/login.php')); ?>" class="btn btn-gold btn-block">Admin Login</a>
                    <a href="<?php echo e(url('')); ?>" class="btn btn-outline btn-block">Public Homepage</a>
                </div>
            <?php else: ?>
                <h1 class="auth-title">Initialize SECRET.AI</h1>
                <p class="auth-subtitle">Connects your MySQL database, seeds the showcase, and creates your secure administrator account.</p>

                <div class="setup-status">
                    <div class="status-item <?php echo $status['connected'] ? 'is-ok' : 'is-err'; ?>">
                        <span class="status-dot"></span>
                        MySQL Database: <?php echo $status['connected'] ? 'Connected' : 'Not Connected'; ?>
                    </div>
                    <div class="status-item <?php echo $status['installed'] ? 'is-ok' : 'is-warn'; ?>">
                        <span class="status-dot"></span>
                        Schema Tables: <?php echo $status['installed'] ? 'Ready' : 'Will be created on submit'; ?>
                    </div>
                </div>

                <?php if (!$status['connected']): ?>
                    <div class="alert alert-error">
                        Update <code>config/config.php</code> with your MySQL host, database name, username, and password, then refresh this page.
                        <?php if ($status['error']): ?>
                            <br><small><?php echo e($status['error']); ?></small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-error"><?php echo e($err); ?></div>
                <?php endforeach; ?>

                <form method="post" action="" class="auth-form" autocomplete="off">
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label for="username">Admin Username</label>
                        <input type="text" id="username" name="username" required minlength="3" maxlength="50"
                               value="<?php echo e(isset($_POST['username']) ? (string)$_POST['username'] : ''); ?>"
                               placeholder="e.g. secretadmin">
                    </div>
                    <div class="form-group">
                        <label for="email">Admin Email (for Password Recovery)</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo e(isset($_POST['email']) ? (string)$_POST['email'] : ''); ?>"
                               placeholder="you@yourdomain.com">
                    </div>
                    <div class="form-group">
                        <label for="password">Admin Password</label>
                        <input type="password" id="password" name="password" required minlength="8"
                               placeholder="Minimum 8 characters">
                    </div>
                    <div class="form-group">
                        <label for="password_confirm">Confirm Password</label>
                        <input type="password" id="password_confirm" name="password_confirm" required minlength="8"
                               placeholder="Re-enter password">
                    </div>
                    <button type="submit" class="btn btn-gold btn-block" <?php echo !$status['connected'] ? 'disabled' : ''; ?>>
                        Complete Setup &amp; Create Admin
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
