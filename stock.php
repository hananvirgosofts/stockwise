<?php

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$user = current_user();
$catalog = $pdo->query(
    'SELECT id, name, code, quantity, min_stock, unit, supplier_id
     FROM products
     ORDER BY name'
)->fetchAll();
$suppliers = $pdo->query('SELECT id, company_name FROM suppliers ORDER BY company_name')->fetchAll();

$productMap = [];
foreach ($catalog as $item) {
    $productMap[(string) $item['id']] = [
        'quantity' => (int) $item['quantity'],
        'min_stock' => (int) $item['min_stock'],
        'unit' => $item['unit'],
        'supplier_id' => $item['supplier_id'] === null ? null : (int) $item['supplier_id'],
    ];
}

$inForm = ['product_id' => '', 'quantity' => '', 'supplier_id' => '', 'note' => ''];
$outForm = ['product_id' => '', 'quantity' => '', 'note' => ''];
$errorsIn = [];
$errorsOut = [];
$postedMode = '';

if (is_post()) {
    require_csrf();
    $postedMode = post_string('mode');
    $productId = (int) post_string('product_id');
    $quantityText = post_string('quantity');
    $note = post_string('note');
    $errors = [];

    if (!isset($productMap[(string) $productId])) {
        $errors['product_id'] = 'Choose a product.';
    }
    if (!preg_match('/^\d+$/', $quantityText) || (int) $quantityText < 1 || (int) $quantityText > 100000) {
        $errors['quantity'] = 'Enter a whole quantity from 1 to 100000.';
    }
    if (text_length($note) > 255) {
        $errors['note'] = 'Keep the note to 255 characters or fewer.';
    }

    $supplierId = null;
    if ($postedMode === 'in') {
        $supplierText = post_string('supplier_id');
        if ($supplierText !== '') {
            if (!ctype_digit($supplierText)) {
                $errors['supplier_id'] = 'Choose a valid supplier.';
            } else {
                $supplierId = (int) $supplierText;
                $supplierCheck = $pdo->prepare('SELECT id FROM suppliers WHERE id = ?');
                $supplierCheck->execute([$supplierId]);
                if (!$supplierCheck->fetch()) {
                    $errors['supplier_id'] = 'Choose a valid supplier.';
                }
            }
        }
        $inForm = [
            'product_id' => (string) $productId,
            'quantity' => $quantityText,
            'supplier_id' => $supplierText ?? '',
            'note' => $note,
        ];
        $errorsIn = $errors;
    } elseif ($postedMode === 'out') {
        $outForm = [
            'product_id' => (string) $productId,
            'quantity' => $quantityText,
            'note' => $note,
        ];
        $errorsOut = $errors;
    } else {
        flash('danger', 'Choose stock in or stock out.');
        redirect('stock.php');
    }

    if (!$errors && ($postedMode === 'in' || $postedMode === 'out')) {
        $product = null;
        foreach ($catalog as $item) {
            if ((int) $item['id'] === $productId) {
                $product = $item;
                break;
            }
        }
        try {
            apply_stock_movement(
                $pdo,
                $productId,
                (int) $user['id'],
                $postedMode,
                (int) $quantityText,
                $postedMode === 'in' ? $supplierId : null,
                $note
            );
            $verb = $postedMode === 'in' ? 'Received' : 'Issued';
            flash('success', $verb . ' ' . (int) $quantityText . ' ' . $product['unit'] . ' of ' . $product['name'] . '.');
            redirect('stock.php?product=' . $productId);
        } catch (RuntimeException $exception) {
            $message = $exception->getMessage();
            if ($postedMode === 'in') {
                $errorsIn['quantity'] = $message;
            } else {
                $errorsOut['quantity'] = $message;
            }
        } catch (Throwable $exception) {
            $message = 'The stock movement could not be saved.';
            if ($postedMode === 'in') {
                $errorsIn['form'] = $message;
            } else {
                $errorsOut['form'] = $message;
            }
        }
    }
}

if ($postedMode === '') {
    $requested = (int) ($_GET['product'] ?? 0);
    if (isset($productMap[(string) $requested])) {
        $inForm['product_id'] = (string) $requested;
        $outForm['product_id'] = (string) $requested;
        if ($productMap[(string) $requested]['supplier_id']) {
            $inForm['supplier_id'] = (string) $productMap[(string) $requested]['supplier_id'];
        }
    }
}

$pageTitle = 'Stock In / Out';
$pageIntro = 'Receiving stock increases the quantity on hand. Issuing stock decreases it and is refused when there is not enough.';
$active = 'stock';
require __DIR__ . '/includes/header.php';

$productJson = json_encode($productMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>

<?php if (!$catalog): ?>
    <div class="alert alert-warning">Add a product before recording stock movements.</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <section class="card h-100">
            <div class="card-body">
                <h2 class="h5">Stock in</h2>
                <p class="text-secondary">Record products that have just been received.</p>
                <?php if (isset($errorsIn['form'])): ?>
                    <div class="alert alert-danger"><?= e($errorsIn['form']) ?></div>
                <?php endif; ?>
                <form method="post" action="stock.php" data-stock-mode="in">
                    <?= csrf_field() ?>
                    <input type="hidden" name="mode" value="in">
                    <div class="mb-3">
                        <label class="form-label" for="in_product">Product</label>
                        <select class="form-select<?= invalid_class($errorsIn, 'product_id') ?>" id="in_product" name="product_id" data-stock-product required <?= $catalog ? '' : 'disabled' ?>>
                            <option value="">Select a product</option>
                            <?php foreach ($catalog as $item): ?>
                                <option value="<?= (int) $item['id'] ?>"<?= selected_attr($inForm['product_id'], $item['id']) ?>>
                                    <?= e($item['code'] . ' — ' . $item['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($errorsIn, 'product_id') ?>
                    </div>
                    <p class="stock-note" data-stock-info>Choose a product to see the quantity on hand.</p>
                    <div class="mb-3">
                        <label class="form-label" for="in_supplier">Supplier</label>
                        <select class="form-select<?= invalid_class($errorsIn, 'supplier_id') ?>" id="in_supplier" name="supplier_id">
                            <option value="">No supplier on this receipt</option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?= (int) $supplier['id'] ?>"<?= selected_attr($inForm['supplier_id'], $supplier['id']) ?>><?= e($supplier['company_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($errorsIn, 'supplier_id') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="in_quantity">Quantity received</label>
                        <input class="form-control<?= invalid_class($errorsIn, 'quantity') ?>" id="in_quantity" name="quantity" type="number" min="1" max="100000" step="1" value="<?= e($inForm['quantity']) ?>" required>
                        <?= field_error($errorsIn, 'quantity') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="in_note">Note</label>
                        <input class="form-control<?= invalid_class($errorsIn, 'note') ?>" id="in_note" name="note" maxlength="255" value="<?= e($inForm['note']) ?>">
                        <?= field_error($errorsIn, 'note') ?>
                    </div>
                    <button class="btn btn-primary" type="submit" <?= $catalog ? '' : 'disabled' ?>>Save stock in</button>
                </form>
            </div>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="card h-100">
            <div class="card-body">
                <h2 class="h5">Stock out</h2>
                <p class="text-secondary">Record products issued or removed from inventory.</p>
                <?php if (isset($errorsOut['form'])): ?>
                    <div class="alert alert-danger"><?= e($errorsOut['form']) ?></div>
                <?php endif; ?>
                <form method="post" action="stock.php" data-stock-mode="out">
                    <?= csrf_field() ?>
                    <input type="hidden" name="mode" value="out">
                    <div class="mb-3">
                        <label class="form-label" for="out_product">Product</label>
                        <select class="form-select<?= invalid_class($errorsOut, 'product_id') ?>" id="out_product" name="product_id" data-stock-product required <?= $catalog ? '' : 'disabled' ?>>
                            <option value="">Select a product</option>
                            <?php foreach ($catalog as $item): ?>
                                <option value="<?= (int) $item['id'] ?>"<?= selected_attr($outForm['product_id'], $item['id']) ?>>
                                    <?= e($item['code'] . ' — ' . $item['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($errorsOut, 'product_id') ?>
                    </div>
                    <p class="stock-note" data-stock-info>Choose a product to see the quantity on hand.</p>
                    <div class="mb-3">
                        <label class="form-label" for="out_quantity">Quantity issued</label>
                        <input class="form-control<?= invalid_class($errorsOut, 'quantity') ?>" id="out_quantity" name="quantity" type="number" min="1" max="100000" step="1" value="<?= e($outForm['quantity']) ?>" required>
                        <?= field_error($errorsOut, 'quantity') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="out_note">Note</label>
                        <input class="form-control<?= invalid_class($errorsOut, 'note') ?>" id="out_note" name="note" maxlength="255" value="<?= e($outForm['note']) ?>">
                        <?= field_error($errorsOut, 'note') ?>
                    </div>
                    <button class="btn btn-primary" type="submit" <?= $catalog ? '' : 'disabled' ?>>Save stock out</button>
                </form>
            </div>
        </section>
    </div>
</div>
<script type="application/json" id="product-data"><?= $productJson === false ? '{}' : $productJson ?></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
