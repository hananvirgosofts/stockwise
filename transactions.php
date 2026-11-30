<?php

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$products = $pdo->query('SELECT id, name, code FROM products ORDER BY name')->fetchAll();

$type = (string) ($_GET['type'] ?? '');
if ($type !== 'in' && $type !== 'out') {
    $type = '';
}
$productId = (int) ($_GET['product_id'] ?? 0);
$fromInput = trim((string) ($_GET['from'] ?? ''));
$toInput = trim((string) ($_GET['to'] ?? ''));
$from = valid_date($fromInput) ? $fromInput : '';
$to = valid_date($toInput) ? $toInput : '';
$rangeError = '';
if ($fromInput !== '' && $from === '') {
    $rangeError = 'Enter a valid start date.';
} elseif ($toInput !== '' && $to === '') {
    $rangeError = 'Enter a valid end date.';
} elseif ($from !== '' && $to !== '' && $from > $to) {
    $rangeError = 'The start date must be on or before the end date.';
    $from = '';
    $to = '';
}

$knownProduct = false;
foreach ($products as $product) {
    if ((int) $product['id'] === $productId) {
        $knownProduct = true;
        break;
    }
}
if (!$knownProduct) {
    $productId = 0;
}

$where = [];
$params = [];
if ($type !== '') {
    $where[] = 't.type = ?';
    $params[] = $type;
}
if ($productId > 0) {
    $where[] = 't.product_id = ?';
    $params[] = $productId;
}
if ($from !== '') {
    $where[] = 't.created_at >= ?';
    $params[] = $from . ' 00:00:00';
}
if ($to !== '') {
    $nextDay = date('Y-m-d', strtotime($to . ' +1 day'));
    $where[] = 't.created_at < ?';
    $params[] = $nextDay . ' 00:00:00';
}

$sql = 'SELECT t.type, t.quantity, t.note, t.created_at,
               p.name AS product_name, p.code, p.unit,
               u.name AS user_name,
               s.company_name AS supplier_name
        FROM transactions t
        INNER JOIN products p ON p.id = t.product_id
        INNER JOIN users u ON u.id = t.user_id
        LEFT JOIN suppliers s ON s.id = t.supplier_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY t.created_at DESC, t.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Transactions';
$pageIntro = 'Every stock movement is kept with the product, quantity, date, and the person who recorded it.';
$active = 'transactions';
require __DIR__ . '/includes/header.php';
?>

<?php if ($rangeError !== ''): ?>
    <div class="alert alert-warning"><?= e($rangeError) ?></div>
<?php endif; ?>

<form class="card mb-4" method="get" action="transactions.php">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="type">Type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">All</option>
                    <option value="in"<?= selected_attr($type, 'in') ?>>Stock in</option>
                    <option value="out"<?= selected_attr($type, 'out') ?>>Stock out</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="product_id">Product</label>
                <select class="form-select" id="product_id" name="product_id">
                    <option value="0">All products</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int) $product['id'] ?>"<?= selected_attr($productId, $product['id']) ?>><?= e($product['code'] . ' — ' . $product['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="from">From</label>
                <input class="form-control" id="from" type="date" name="from" value="<?= e($fromInput) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="to">To</label>
                <input class="form-control" id="to" type="date" name="to" value="<?= e($toInput) ?>">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="transactions.php">Clear</a>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Product</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>User</th>
                    <th>Supplier</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="7" class="text-secondary">No transactions match these filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e(format_datetime($row['created_at'])) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($row['product_name']) ?></div>
                            <div class="small text-secondary"><?= e($row['code']) ?></div>
                        </td>
                        <td>
                            <?php if ($row['type'] === 'in'): ?>
                                <span class="badge text-bg-success">Stock in</span>
                            <?php else: ?>
                                <span class="badge text-bg-danger">Stock out</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $row['quantity'] ?> <?= e($row['unit']) ?></td>
                        <td><?= e($row['user_name']) ?></td>
                        <td><?= e_or_dash($row['supplier_name']) ?></td>
                        <td><?= e_or_dash($row['note']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
