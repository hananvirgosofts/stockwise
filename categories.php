<?php

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$errors = [];
$submitted = false;
$form = ['id' => '', 'name' => '', 'description' => ''];

if (is_post()) {
    require_csrf();
    $submitted = true;
    $action = post_string('action');

    if ($action === 'delete') {
        $id = (int) post_string('id');
        $used = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $used->execute([$id]);
        if ((int) $used->fetchColumn() > 0) {
            flash('danger', 'This category still has products, so it cannot be deleted.');
        } else {
            $delete = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $delete->execute([$id]);
            flash($delete->rowCount() ? 'success' : 'danger', $delete->rowCount() ? 'Category deleted.' : 'Category not found.');
        }
        redirect('categories.php');
    }

    if ($action === 'save') {
        $form = [
            'id' => (string) (int) post_string('id'),
            'name' => post_string('name'),
            'description' => post_string('description'),
        ];
        if ($form['name'] === '' || text_length($form['name']) > 100) {
            $errors['name'] = 'Enter a category name of 100 characters or fewer.';
        }
        if (text_length($form['description']) > 255) {
            $errors['description'] = 'Keep the description to 255 characters or fewer.';
        }
        if (!isset($errors['name'])) {
            $check = $pdo->prepare('SELECT id FROM categories WHERE name = ? AND id <> ?');
            $check->execute([$form['name'], (int) $form['id']]);
            if ($check->fetch()) {
                $errors['name'] = 'That category name is already used.';
            }
        }
        if (!$errors) {
            $description = $form['description'] === '' ? null : $form['description'];
            if ((int) $form['id'] === 0) {
                $insert = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
                $insert->execute([$form['name'], $description]);
                flash('success', 'Category added.');
            } else {
                $update = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
                $update->execute([$form['name'], $description, (int) $form['id']]);
                flash('success', 'Category updated.');
            }
            redirect('categories.php');
        }
    }
}

if (!$submitted && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('danger', 'Category not found.');
        redirect('categories.php');
    }
    $form = [
        'id' => (string) $existing['id'],
        'name' => $existing['name'],
        'description' => (string) $existing['description'],
    ];
}

$categories = $pdo->query(
    'SELECT c.id, c.name, c.description,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c
     ORDER BY c.name'
)->fetchAll();
$editing = (int) $form['id'] > 0;

$pageTitle = 'Categories';
$pageIntro = 'Group products so the catalog and reports stay easy to scan.';
$active = 'categories';
require __DIR__ . '/includes/header.php';
?>

<section class="card mb-4">
    <div class="card-body">
        <h2 class="h5"><?= $editing ? 'Edit category' : 'Add category' ?></h2>
        <form method="post" action="categories.php" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <div class="col-md-4">
                <label class="form-label" for="name">Name</label>
                <input class="form-control<?= invalid_class($errors, 'name') ?>" id="name" name="name" maxlength="100" value="<?= e($form['name']) ?>" required>
                <?= field_error($errors, 'name') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="description">Description</label>
                <input class="form-control<?= invalid_class($errors, 'description') ?>" id="description" name="description" maxlength="255" value="<?= e($form['description']) ?>">
                <?= field_error($errors, 'description') ?>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button class="btn btn-primary" type="submit"><?= $editing ? 'Save' : 'Add' ?></button>
                <?php if ($editing): ?>
                    <a class="btn btn-outline-secondary" href="categories.php">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Products</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$categories): ?>
                    <tr><td colspan="4" class="text-secondary">No categories yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($category['name']) ?></td>
                        <td><?= e_or_dash($category['description']) ?></td>
                        <td><?= (int) $category['product_count'] ?></td>
                        <td>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="categories.php?edit=<?= (int) $category['id'] ?>">Edit</a>
                                <form method="post" data-confirm="Delete <?= e($category['name']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
