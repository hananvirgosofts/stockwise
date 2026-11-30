<?php

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$user = current_user();
$errors = [];
$submitted = false;
$form = [
    'id' => '',
    'name' => '',
    'code' => '',
    'category_id' => '',
    'supplier_id' => '',
    'unit_price' => '',
    'quantity' => '0',
    'min_stock' => '0',
    'unit' => 'pcs',
];

if (is_post()) {
    require_admin();
    require_csrf();
    $submitted = true;
    $action = post_string('action');

    if ($action === 'delete') {
        $id = (int) post_string('id');
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE product_id = ?');
        $countStmt->execute([$id]);
        if ((int) $countStmt->fetchColumn() > 0) {
            flash('danger', 'This product has transaction history and cannot be deleted.');
        } else {
            $delete = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $delete->execute([$id]);
            flash($delete->rowCount() ? 'success' : 'danger', $delete->rowCount() ? 'Product deleted.' : 'Product not found.');
        }
        redirect('products.php');
    }

    if ($action === 'save') {
        $form = [
            'id' => (string) (int) post_string('id'),
            'name' => post_string('name'),
            'code' => strtoupper(post_string('code')),
            'category_id' => post_string('category_id'),
            'supplier_id' => post_string('supplier_id'),
            'unit_price' => post_string('unit_price'),
            'quantity' => post_string('quantity'),
            'min_stock' => post_string('min_stock'),
            'unit' => post_string('unit'),
        ];

        if ($form['name'] === '' || text_length($form['name']) > 150) {
            $errors['name'] = 'Enter a product name of 150 characters or fewer.';
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{1,49}$/', $form['code'])) {
            $errors['code'] = 'Use 2 to 50 letters, numbers, or hyphens.';
        }
        if ($form['category_id'] === '' || !ctype_digit($form['category_id'])) {
            $errors['category_id'] = 'Choose a category.';
        }
        if ($form['supplier_id'] !== '' && !ctype_digit($form['supplier_id'])) {
            $errors['supplier_id'] = 'Choose a valid supplier.';
        }
        if (!is_numeric($form['unit_price']) || (float) $form['unit_price'] < 0 || (float) $form['unit_price'] > 9999999.99) {
            $errors['unit_price'] = 'Enter a price from 0 to 9999999.99.';
        }
        if ($form['unit'] === '' || text_length($form['unit']) > 30) {
            $errors['unit'] = 'Enter a unit such as pcs, box, or ream.';
        }
        if ($form['min_stock'] === '' || !preg_match('/^\d+$/', $form['min_stock']) || (int) $form['min_stock'] > 100000) {
            $errors['min_stock'] = 'Enter a minimum from 0 to 100000.';
        }
        $isNew = (int) $form['id'] === 0;
        if ($isNew && ($form['quantity'] === '' || !preg_match('/^\d+$/', $form['quantity']) || (int) $form['quantity'] > 100000)) {
            $errors['quantity'] = 'Enter an opening quantity from 0 to 100000.';
        }

        $categoryId = (int) $form['category_id'];
        $supplierId = $form['supplier_id'] === '' ? null : (int) $form['supplier_id'];
        if (!isset($errors['category_id'])) {
            $categoryCheck = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
            $categoryCheck->execute([$categoryId]);
            if (!$categoryCheck->fetch()) {
                $errors['category_id'] = 'Choose a valid category.';
            }
        }
        if ($supplierId !== null && !isset($errors['supplier_id'])) {
            $supplierCheck = $pdo->prepare('SELECT id FROM suppliers WHERE id = ?');
            $supplierCheck->execute([$supplierId]);
            if (!$supplierCheck->fetch()) {
                $errors['supplier_id'] = 'Choose a valid supplier.';
            }
        }
        if (!isset($errors['code'])) {
            $codeCheck = $pdo->prepare('SELECT id FROM products WHERE code = ? AND id <> ?');
            $codeCheck->execute([$form['code'], (int) $form['id']]);
            if ($codeCheck->fetch()) {
                $errors['code'] = 'That product code is already in use.';
            }
        }

        if (!$errors) {
            $price = round((float) $form['unit_price'], 2);
            $minStock = (int) $form['min_stock'];
            try {
                if ($isNew) {
                    $pdo->beginTransaction();
                    $insert = $pdo->prepare(
                        'INSERT INTO products (category_id, supplier_id, name, code, unit_price, quantity, min_stock, unit)
                         VALUES (?, ?, ?, ?, ?, 0, ?, ?)'
                    );
                    $insert->execute([$categoryId, $supplierId, $form['name'], $form['code'], $price, $minStock, $form['unit']]);
                    $newId = (int) $pdo->lastInsertId();
                    $opening = (int) $form['quantity'];
                    if ($opening > 0) {
                        apply_stock_movement($pdo, $newId, (int) $user['id'], 'in', $opening, $supplierId, 'Opening balance');
                    }
                    $pdo->commit();
                    flash('success', 'Product added.');
                } else {
                    $update = $pdo->prepare(
                        'UPDATE products
                         SET category_id = ?, supplier_id = ?, name = ?, code = ?, unit_price = ?, min_stock = ?, unit = ?
                         WHERE id = ?'
                    );
                    $update->execute([$categoryId, $supplierId, $form['name'], $form['code'], $price, $minStock, $form['unit'], (int) $form['id']]);
                    if ($update->rowCount() === 0) {
                        $exists = $pdo->prepare('SELECT id FROM products WHERE id = ?');
                        $exists->execute([(int) $form['id']]);
                        if (!$exists->fetch()) {
                            flash('danger', 'Product not found.');
                            redirect('products.php');
                        }
                    }
                    flash('success', 'Product updated. Change the quantity from Stock In / Out.');
                }
                redirect('products.php');
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception instanceof RuntimeException) {
                    $errors['quantity'] = $exception->getMessage();
                } elseif ($exception instanceof PDOException && $exception->getCode() === '23000') {
                    $errors['code'] = 'That product code is already in use.';
                } else {
                    $errors['form'] = 'The product could not be saved.';
                }
            }
        }
    }
}

if (!$submitted && is_admin() && isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $editStmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $editStmt->execute([$editId]);
    $existing = $editStmt->fetch();
    if (!$existing) {
        flash('danger', 'Product not found.');
        redirect('products.php');
    }
    $form = [
        'id' => (string) $existing['id'],
        'name' => $existing['name'],
        'code' => $existing['code'],
        'category_id' => (string) $existing['category_id'],
        'supplier_id' => $existing['supplier_id'] === null ? '' : (string) $existing['supplier_id'],
        'unit_price' => (string) $existing['unit_price'],
        'quantity' => (string) $existing['quantity'],
        'min_stock' => (string) $existing['min_stock'],
        'unit' => $existing['unit'],
    ];
}

$search = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT p.id, p.name, p.code, p.unit_price, p.quantity, p.min_stock, p.unit,
               c.name AS category_name, s.company_name AS supplier_name
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        LEFT JOIN suppliers s ON s.id = p.supplier_id';
$params = [];
if ($search !== '') {
    $sql .= " WHERE (p.name LIKE ? ESCAPE '\\\\' OR p.code LIKE ? ESCAPE '\\\\')";
    $term = like_contains($search);
    $params = [$term, $term];
}
$sql .= ' ORDER BY p.name';
$list = $pdo->prepare($sql);
$list->execute($params);
$products = $list->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$suppliers = $pdo->query('SELECT id, company_name FROM suppliers ORDER BY company_name')->fetchAll();
$editing = (int) $form['id'] > 0;

$pageTitle = 'Products';
$pageIntro = is_admin()
    ? 'Add and update names, codes, prices, and minimum levels. Quantities change only through stock movements.'
    : 'Review product codes, prices, and the quantity currently on hand.';
$active = 'products';
require __DIR__ . '/includes/header.php';
?>

<?php if (is_admin()): ?>
    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h5"><?= $editing ? 'Edit product' : 'Add product' ?></h2>
            <?php if (isset($errors['form'])): ?>
                <div class="alert alert-danger"><?= e($errors['form']) ?></div>
            <?php endif; ?>
            <?php if (!$categories): ?>
                <div class="alert alert-warning mb-0">Add a category before creating a product.</div>
            <?php else: ?>
                <form method="post" action="products.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Name</label>
                            <input class="form-control<?= invalid_class($errors, 'name') ?>" id="name" name="name" maxlength="150" value="<?= e($form['name']) ?>" required>
                            <?= field_error($errors, 'name') ?>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="code">Code</label>
                            <input class="form-control<?= invalid_class($errors, 'code') ?>" id="code" name="code" maxlength="50" value="<?= e($form['code']) ?>" required>
                            <?= field_error($errors, 'code') ?>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="unit">Unit</label>
                            <input class="form-control<?= invalid_class($errors, 'unit') ?>" id="unit" name="unit" list="unit-options" maxlength="30" value="<?= e($form['unit']) ?>" required>
                            <datalist id="unit-options">
                                <option value="pcs"></option>
                                <option value="box"></option>
                                <option value="ream"></option>
                                <option value="bottle"></option>
                                <option value="pack"></option>
                            </datalist>
                            <?= field_error($errors, 'unit') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="category_id">Category</label>
                            <select class="form-select<?= invalid_class($errors, 'category_id') ?>" id="category_id" name="category_id" required>
                                <option value="">Select a category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>"<?= selected_attr($form['category_id'], $category['id']) ?>><?= e($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= field_error($errors, 'category_id') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="supplier_id">Preferred supplier</label>
                            <select class="form-select<?= invalid_class($errors, 'supplier_id') ?>" id="supplier_id" name="supplier_id">
                                <option value="">No preferred supplier</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?= (int) $supplier['id'] ?>"<?= selected_attr($form['supplier_id'], $supplier['id']) ?>><?= e($supplier['company_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= field_error($errors, 'supplier_id') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="unit_price">Unit price (Rs.)</label>
                            <input class="form-control<?= invalid_class($errors, 'unit_price') ?>" id="unit_price" name="unit_price" type="number" min="0" max="9999999.99" step="0.01" value="<?= e($form['unit_price']) ?>" required>
                            <?= field_error($errors, 'unit_price') ?>
                        </div>
                        <?php if ($editing): ?>
                            <div class="col-md-4">
                                <label class="form-label">On hand</label>
                                <input class="form-control" value="<?= (int) $form['quantity'] ?> <?= e($form['unit']) ?>" disabled>
                                <div class="form-text">Record a stock movement to change this quantity.</div>
                            </div>
                        <?php else: ?>
                            <div class="col-md-4">
                                <label class="form-label" for="quantity">Opening quantity</label>
                                <input class="form-control<?= invalid_class($errors, 'quantity') ?>" id="quantity" name="quantity" type="number" min="0" max="100000" step="1" value="<?= e($form['quantity']) ?>" required>
                                <?= field_error($errors, 'quantity') ?>
                            </div>
                        <?php endif; ?>
                        <div class="col-md-4">
                            <label class="form-label" for="min_stock">Minimum level</label>
                            <input class="form-control<?= invalid_class($errors, 'min_stock') ?>" id="min_stock" name="min_stock" type="number" min="0" max="100000" step="1" value="<?= e($form['min_stock']) ?>" required>
                            <?= field_error($errors, 'min_stock') ?>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add product' ?></button>
                        <?php if ($editing): ?>
                            <a class="btn btn-outline-secondary" href="products.php">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<form class="row g-2 align-items-center mb-3" method="get" action="products.php">
    <div class="col-sm-8 col-md-5">
        <label class="visually-hidden" for="q">Search products</label>
        <input class="form-control" id="q" type="search" name="q" value="<?= e($search) ?>" placeholder="Search by name or code">
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" type="submit">Search</button>
    </div>
    <?php if ($search !== ''): ?>
        <div class="col-auto">
            <a class="btn btn-outline-secondary" href="products.php">Clear</a>
        </div>
    <?php endif; ?>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Supplier</th>
                    <th>Price</th>
                    <th>On hand</th>
                    <th>Minimum</th>
                    <th>Status</th>
                    <?php if (is_admin()): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!$products): ?>
                    <tr>
                        <td colspan="<?= is_admin() ? 9 : 8 ?>" class="text-secondary">No products match this search.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                    <?php $low = low_stock($product); ?>
                    <tr class="<?= $low ? 'row-low' : '' ?>">
                        <td><?= e($product['code']) ?></td>
                        <td class="fw-semibold"><?= e($product['name']) ?></td>
                        <td><?= e($product['category_name']) ?></td>
                        <td><?= e_or_dash($product['supplier_name']) ?></td>
                        <td><?= e(money($product['unit_price'])) ?></td>
                        <td><?= (int) $product['quantity'] ?> <?= e($product['unit']) ?></td>
                        <td><?= (int) $product['min_stock'] ?></td>
                        <td>
                            <?php if ($low): ?>
                                <span class="badge text-bg-warning">Low stock</span>
                            <?php else: ?>
                                <span class="badge text-bg-success">OK</span>
                            <?php endif; ?>
                        </td>
                        <?php if (is_admin()): ?>
                            <td>
                                <div class="d-flex gap-2">
                                    <a class="btn btn-sm btn-outline-primary" href="products.php?edit=<?= (int) $product['id'] ?>">Edit</a>
                                    <form method="post" data-confirm="Delete <?= e($product['name']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
