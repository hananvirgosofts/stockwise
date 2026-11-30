<?php

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$errors = [];
$submitted = false;
$form = [
    'id' => '',
    'company_name' => '',
    'contact_person' => '',
    'phone' => '',
    'email' => '',
    'address' => '',
];

if (is_post()) {
    require_csrf();
    $submitted = true;
    $action = post_string('action');

    if ($action === 'delete') {
        $id = (int) post_string('id');
        $delete = $pdo->prepare('DELETE FROM suppliers WHERE id = ?');
        $delete->execute([$id]);
        flash(
            $delete->rowCount() ? 'success' : 'danger',
            $delete->rowCount() ? 'Supplier deleted. Linked products stay in the catalog.' : 'Supplier not found.'
        );
        redirect('suppliers.php');
    }

    if ($action === 'save') {
        $form = [
            'id' => (string) (int) post_string('id'),
            'company_name' => post_string('company_name'),
            'contact_person' => post_string('contact_person'),
            'phone' => post_string('phone'),
            'email' => strtolower(post_string('email')),
            'address' => post_string('address'),
        ];
        if ($form['company_name'] === '' || text_length($form['company_name']) > 150) {
            $errors['company_name'] = 'Enter a company name of 150 characters or fewer.';
        }
        if ($form['contact_person'] === '' || text_length($form['contact_person']) > 100) {
            $errors['contact_person'] = 'Enter a contact person of 100 characters or fewer.';
        }
        if (!preg_match('/^[0-9+()\-\s]{7,30}$/', $form['phone'])) {
            $errors['phone'] = 'Enter a phone number using digits, spaces, +, or hyphens.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || text_length($form['email']) > 150) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($form['address'] === '' || text_length($form['address']) > 255) {
            $errors['address'] = 'Enter an address of 255 characters or fewer.';
        }

        if (!$errors) {
            $params = [$form['company_name'], $form['contact_person'], $form['phone'], $form['email'], $form['address']];
            if ((int) $form['id'] === 0) {
                $insert = $pdo->prepare(
                    'INSERT INTO suppliers (company_name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)'
                );
                $insert->execute($params);
                flash('success', 'Supplier added.');
            } else {
                $params[] = (int) $form['id'];
                $update = $pdo->prepare(
                    'UPDATE suppliers
                     SET company_name = ?, contact_person = ?, phone = ?, email = ?, address = ?
                     WHERE id = ?'
                );
                $update->execute($params);
                flash('success', 'Supplier updated.');
            }
            redirect('suppliers.php');
        }
    }
}

if (!$submitted && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('danger', 'Supplier not found.');
        redirect('suppliers.php');
    }
    $form = [
        'id' => (string) $existing['id'],
        'company_name' => $existing['company_name'],
        'contact_person' => $existing['contact_person'],
        'phone' => $existing['phone'],
        'email' => $existing['email'],
        'address' => $existing['address'],
    ];
}

$suppliers = $pdo->query(
    'SELECT s.id, s.company_name, s.contact_person, s.phone, s.email, s.address,
            (SELECT COUNT(*) FROM products p WHERE p.supplier_id = s.id) AS product_count
     FROM suppliers s
     ORDER BY s.company_name'
)->fetchAll();
$editing = (int) $form['id'] > 0;

$pageTitle = 'Suppliers';
$pageIntro = 'Keep company, contact, and address details for the businesses that supply stock.';
$active = 'suppliers';
require __DIR__ . '/includes/header.php';
?>

<section class="card mb-4">
    <div class="card-body">
        <h2 class="h5"><?= $editing ? 'Edit supplier' : 'Add supplier' ?></h2>
        <form method="post" action="suppliers.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="company_name">Company</label>
                    <input class="form-control<?= invalid_class($errors, 'company_name') ?>" id="company_name" name="company_name" maxlength="150" value="<?= e($form['company_name']) ?>" required>
                    <?= field_error($errors, 'company_name') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="contact_person">Contact person</label>
                    <input class="form-control<?= invalid_class($errors, 'contact_person') ?>" id="contact_person" name="contact_person" maxlength="100" value="<?= e($form['contact_person']) ?>" required>
                    <?= field_error($errors, 'contact_person') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="phone">Phone</label>
                    <input class="form-control<?= invalid_class($errors, 'phone') ?>" id="phone" name="phone" maxlength="30" value="<?= e($form['phone']) ?>" required>
                    <?= field_error($errors, 'phone') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control<?= invalid_class($errors, 'email') ?>" id="email" name="email" type="email" maxlength="150" value="<?= e($form['email']) ?>" required>
                    <?= field_error($errors, 'email') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="address">Address</label>
                    <input class="form-control<?= invalid_class($errors, 'address') ?>" id="address" name="address" maxlength="255" value="<?= e($form['address']) ?>" required>
                    <?= field_error($errors, 'address') ?>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add supplier' ?></button>
                <?php if ($editing): ?>
                    <a class="btn btn-outline-secondary" href="suppliers.php">Cancel</a>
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
                    <th>Company</th>
                    <th>Contact</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Products</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$suppliers): ?>
                    <tr><td colspan="7" class="text-secondary">No suppliers yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($suppliers as $supplier): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($supplier['company_name']) ?></td>
                        <td><?= e($supplier['contact_person']) ?></td>
                        <td><?= e($supplier['phone']) ?></td>
                        <td><?= e($supplier['email']) ?></td>
                        <td><?= e($supplier['address']) ?></td>
                        <td><?= (int) $supplier['product_count'] ?></td>
                        <td>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="suppliers.php?edit=<?= (int) $supplier['id'] ?>">Edit</a>
                                <form method="post" data-confirm="Delete <?= e($supplier['company_name']) ?>? Products will remain, without this supplier link.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $supplier['id'] ?>">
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
