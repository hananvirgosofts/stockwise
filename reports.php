<?php

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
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

$inventory = $pdo->query(
    'SELECT p.name, p.code, p.quantity, p.min_stock, p.unit_price, p.unit, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     ORDER BY p.name'
)->fetchAll();

$where = [];
$params = [];
if ($from !== '') {
    $where[] = 't.created_at >= ?';
    $params[] = $from . ' 00:00:00';
}
if ($to !== '') {
    $where[] = 't.created_at < ?';
    $params[] = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
}
$movementSql = 'SELECT p.name, p.code, p.unit,
            COALESCE(SUM(CASE WHEN t.type = \'in\' THEN t.quantity ELSE 0 END), 0) AS qty_in,
            COALESCE(SUM(CASE WHEN t.type = \'out\' THEN t.quantity ELSE 0 END), 0) AS qty_out
        FROM transactions t
        INNER JOIN products p ON p.id = t.product_id';
if ($where) {
    $movementSql .= ' WHERE ' . implode(' AND ', $where);
}
$movementSql .= ' GROUP BY p.id, p.name, p.code, p.unit ORDER BY p.name';
$movementStmt = $pdo->prepare($movementSql);
$movementStmt->execute($params);
$movements = $movementStmt->fetchAll();

$totalUnits = 0;
$totalValue = 0.0;
$lowItems = [];
foreach ($inventory as $item) {
    $totalUnits += (int) $item['quantity'];
    $totalValue += (int) $item['quantity'] * (float) $item['unit_price'];
    if (low_stock($item)) {
        $lowItems[] = $item;
    }
}
$movedIn = 0;
$movedOut = 0;
foreach ($movements as $movement) {
    $movedIn += (int) $movement['qty_in'];
    $movedOut += (int) $movement['qty_out'];
}

$pageTitle = 'Reports';
$pageIntro = 'Review the current catalog, products below minimum, and how much stock moved in a date range.';
$active = 'reports';
require __DIR__ . '/includes/header.php';
?>

<div class="print-header">
    <h1>StockWise inventory report</h1>
    <p>Prepared by <?= e(current_user()['name']) ?> on <?= e(date('d M Y, h:i A')) ?>.</p>
</div>

<div class="d-flex justify-content-end mb-3 no-print">
    <button class="btn btn-outline-secondary" type="button" data-print>Print report</button>
</div>

<?php if ($rangeError !== ''): ?>
    <div class="alert alert-warning no-print"><?= e($rangeError) ?></div>
<?php endif; ?>

<section class="card mb-4">
    <div class="card-body">
        <h2 class="h5">Current inventory</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>On hand</th>
                        <th>Minimum</th>
                        <th>Unit price</th>
                        <th>Value</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$inventory): ?>
                        <tr><td colspan="8" class="text-secondary">No products are in the catalog.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($inventory as $item): ?>
                        <?php $value = (int) $item['quantity'] * (float) $item['unit_price']; ?>
                        <tr class="<?= low_stock($item) ? 'row-low' : '' ?>">
                            <td><?= e($item['code']) ?></td>
                            <td class="fw-semibold"><?= e($item['name']) ?></td>
                            <td><?= e($item['category_name']) ?></td>
                            <td><?= (int) $item['quantity'] ?> <?= e($item['unit']) ?></td>
                            <td><?= (int) $item['min_stock'] ?></td>
                            <td><?= e(money($item['unit_price'])) ?></td>
                            <td><?= e(money($value)) ?></td>
                            <td><?= low_stock($item) ? 'Low stock' : 'OK' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($inventory): ?>
                    <tfoot>
                        <tr>
                            <th colspan="3">Total</th>
                            <th><?= number_format($totalUnits) ?></th>
                            <th></th>
                            <th></th>
                            <th><?= e(money($totalValue)) ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</section>

<section class="card mb-4">
    <div class="card-body">
        <h2 class="h5">Low-stock products</h2>
        <?php if (!$lowItems): ?>
            <p class="text-secondary mb-0">No product is below its minimum level.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Product</th>
                            <th>On hand</th>
                            <th>Minimum</th>
                            <th>Short by</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowItems as $item): ?>
                            <tr class="row-low">
                                <td><?= e($item['code']) ?></td>
                                <td class="fw-semibold"><?= e($item['name']) ?></td>
                                <td><?= (int) $item['quantity'] ?> <?= e($item['unit']) ?></td>
                                <td><?= (int) $item['min_stock'] ?></td>
                                <td><?= (int) $item['min_stock'] - (int) $item['quantity'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-3 align-items-start">
            <div>
                <h2 class="h5 mb-1">Stock movements</h2>
                <p class="text-secondary mb-0">
                    In <?= number_format($movedIn) ?> · Out <?= number_format($movedOut) ?> · Net <?= number_format($movedIn - $movedOut) ?>
                    <?php if ($from === '' && $to === ''): ?>
                        · all dates
                    <?php else: ?>
                        · <?= e($from !== '' ? $from : 'start') ?> to <?= e($to !== '' ? $to : 'today') ?>
                    <?php endif; ?>
                </p>
            </div>
            <form class="row g-2 align-items-end no-print" method="get" action="reports.php">
                <div class="col-auto">
                    <label class="form-label" for="from">From</label>
                    <input class="form-control" id="from" type="date" name="from" value="<?= e($fromInput) ?>">
                </div>
                <div class="col-auto">
                    <label class="form-label" for="to">To</label>
                    <input class="form-control" id="to" type="date" name="to" value="<?= e($toInput) ?>">
                </div>
                <div class="col-auto d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Apply</button>
                    <a class="btn btn-outline-secondary" href="reports.php">All dates</a>
                </div>
            </form>
        </div>
        <div class="table-responsive mt-3">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Product</th>
                        <th>Stock in</th>
                        <th>Stock out</th>
                        <th>Net</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$movements): ?>
                        <tr><td colspan="5" class="text-secondary">No movements in this date range.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($movements as $movement): ?>
                        <tr>
                            <td><?= e($movement['code']) ?></td>
                            <td class="fw-semibold"><?= e($movement['name']) ?></td>
                            <td><?= (int) $movement['qty_in'] ?> <?= e($movement['unit']) ?></td>
                            <td><?= (int) $movement['qty_out'] ?> <?= e($movement['unit']) ?></td>
                            <td><?= (int) $movement['qty_in'] - (int) $movement['qty_out'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
