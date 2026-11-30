<?php

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$current = current_user();
$errors = [];
$form = ['name' => '', 'email' => '', 'role' => 'staff'];

if (is_post()) {
    require_csrf();
    $action = post_string('action');

    if ($action === 'role') {
        $id = (int) post_string('id');
        $role = post_string('role');
        if ($role !== 'admin' && $role !== 'staff') {
            flash('danger', 'Choose a valid role.');
            redirect('users.php');
        }
        if ($id === (int) $current['id']) {
            flash('danger', 'You cannot change your own role.');
            redirect('users.php');
        }
        $targetStmt = $pdo->prepare('SELECT id, name, role FROM users WHERE id = ?');
        $targetStmt->execute([$id]);
        $target = $targetStmt->fetch();
        if (!$target) {
            flash('danger', 'User not found.');
            redirect('users.php');
        }
        $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($target['role'] === 'admin' && $role === 'staff' && $adminCount < 2) {
            flash('danger', 'The system needs at least one administrator.');
            redirect('users.php');
        }
        $update = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $update->execute([$role, $id]);
        flash('success', 'Role updated for ' . $target['name'] . '.');
        redirect('users.php');
    }

    if ($action === 'create') {
        $form = [
            'name' => post_string('name'),
            'email' => strtolower(post_string('email')),
            'role' => post_string('role'),
        ];
        $password = post_raw('password');
        $confirm = post_raw('confirm');
        if ($form['name'] === '' || text_length($form['name']) > 100) {
            $errors['name'] = 'Enter a name of 100 characters or fewer.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || text_length($form['email']) > 150) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($form['role'] !== 'admin' && $form['role'] !== 'staff') {
            $errors['role'] = 'Choose a valid role.';
        }
        if (strlen($password) < 6 || strlen($password) > 72) {
            $errors['password'] = 'Use a password of 6 to 72 characters.';
        }
        if ($password !== $confirm) {
            $errors['confirm'] = 'Passwords do not match.';
        }
        if (!isset($errors['email'])) {
            $emailCheck = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $emailCheck->execute([$form['email']]);
            if ($emailCheck->fetch()) {
                $errors['email'] = 'That email is already registered.';
            }
        }
        if (!$errors) {
            $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $insert->execute([$form['name'], $form['email'], password_hash($password, PASSWORD_DEFAULT), $form['role']]);
            flash('success', 'User account created.');
            redirect('users.php');
        }
    }
}

$users = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY role, name')->fetchAll();

$pageTitle = 'Users';
$pageIntro = 'Administrators manage accounts. Inventory staff can record movements and review quantities.';
$active = 'users';
require __DIR__ . '/includes/header.php';
?>

<section class="card mb-4">
    <div class="card-body">
        <h2 class="h5">Add user</h2>
        <form method="post" action="users.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="name">Name</label>
                    <input class="form-control<?= invalid_class($errors, 'name') ?>" id="name" name="name" maxlength="100" value="<?= e($form['name']) ?>" required>
                    <?= field_error($errors, 'name') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control<?= invalid_class($errors, 'email') ?>" id="email" name="email" type="email" maxlength="150" value="<?= e($form['email']) ?>" required>
                    <?= field_error($errors, 'email') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="role">Role</label>
                    <select class="form-select<?= invalid_class($errors, 'role') ?>" id="role" name="role">
                        <option value="staff"<?= selected_attr($form['role'], 'staff') ?>>Inventory staff</option>
                        <option value="admin"<?= selected_attr($form['role'], 'admin') ?>>Administrator</option>
                    </select>
                    <?= field_error($errors, 'role') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control<?= invalid_class($errors, 'password') ?>" id="password" name="password" type="password" minlength="6" maxlength="72" autocomplete="new-password" required>
                    <?= field_error($errors, 'password') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="confirm">Confirm password</label>
                    <input class="form-control<?= invalid_class($errors, 'confirm') ?>" id="confirm" name="confirm" type="password" minlength="6" maxlength="72" autocomplete="new-password" required>
                    <?= field_error($errors, 'confirm') ?>
                </div>
            </div>
            <button class="btn btn-primary mt-3" type="submit">Create account</button>
        </form>
    </div>
</section>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Added</th>
                    <th>Change role</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $account): ?>
                    <tr>
                        <td class="fw-semibold">
                            <?= e($account['name']) ?>
                            <?php if ((int) $account['id'] === (int) $current['id']): ?>
                                <span class="badge text-bg-secondary">You</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($account['email']) ?></td>
                        <td><?= e(role_label($account['role'])) ?></td>
                        <td><?= e(format_datetime($account['created_at'])) ?></td>
                        <td>
                            <?php if ((int) $account['id'] === (int) $current['id']): ?>
                                <span class="text-secondary small">Your role stays as it is.</span>
                            <?php else: ?>
                                <form method="post" class="d-flex gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="role">
                                    <input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                                    <select class="form-select form-select-sm" name="role" aria-label="Role for <?= e($account['name']) ?>">
                                        <option value="staff"<?= selected_attr($account['role'], 'staff') ?>>Inventory staff</option>
                                        <option value="admin"<?= selected_attr($account['role'], 'admin') ?>>Administrator</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
