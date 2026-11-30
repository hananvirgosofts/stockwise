<?php

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('dashboard.php');
}

$email = '';
$error = '';

if (is_post()) {
    $email = strtolower(post_string('email'));
    $password = post_raw('password');

    if (!csrf_ok()) {
        $error = 'The form expired. Please try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        $stmt = db()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $account = $stmt->fetch();
        $hash = $account['password_hash'] ?? '$2y$12$uCojVS1U2EiIqERp7dzEq.SUldyyzQLWvzYOcoJwh/oJE1C.WIhqy';
        $valid = password_verify($password, $hash);

        if (!$account || !$valid) {
            $error = 'Email or password is incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $account['id'];
            redirect('dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in · StockWise</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
<div class="login-shell">
    <section class="login-aside">
        <p class="login-place">Thal University Bhakkar</p>
        <h1>StockWise</h1>
        <p class="login-lead">The stockroom record for a shop, a laboratory, or a department store.</p>
        <p class="login-caption">Opening stockroom</p>
        <div class="login-ledger" aria-label="Opening stockroom">
            <div><strong>8</strong><span>Products</span></div>
            <div><strong>142</strong><span>Units on hand</span></div>
            <div><strong class="warn">4</strong><span>Below minimum</span></div>
        </div>
    </section>
    <section class="login-panel">
        <div class="login-card">
            <h2 class="h3">Sign in</h2>
            <p class="text-secondary mb-4">Use the account for your role.</p>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <?php render_flash(); ?>
            <form method="post" action="login.php" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Log in</button>
            </form>
            <div class="demo-accounts">
                <p>Presentation accounts</p>
                <div class="account-row"><b>Admin</b><span>admin@stockwise.test</span><span>admin123</span></div>
                <div class="account-row"><b>Staff</b><span>staff@stockwise.test</span><span>staff123</span></div>
            </div>
        </div>
    </section>
</div>
</body>
</html>
