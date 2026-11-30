<?php

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$stats = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM products) AS product_count,
        (SELECT COALESCE(SUM(quantity), 0) FROM products) AS total_units,
        (SELECT COALESCE(SUM(quantity * unit_price), 0) FROM products) AS inventory_value,
        (SELECT COUNT(*) FROM products WHERE quantity < min_stock) AS low_count,
        (SELECT COUNT(*) FROM suppliers) AS supplier_count'
)->fetch();

$recent = $pdo->query(
    'SELECT t.type, t.quantity, t.created_at, p.name AS product_name, p.code, p.unit, u.name AS user_name
     FROM transactions t
     INNER JOIN products p ON p.id = t.product_id
     INNER JOIN users u ON u.id = t.user_id
     ORDER BY t.created_at DESC, t.id DESC
     LIMIT 8'
)->fetchAll();

$lowItems = $pdo->query(
    'SELECT p.id, p.name, p.code, p.quantity, p.min_stock, p.unit, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.quantity < p.min_stock
     ORDER BY (p.min_stock - p.quantity) DESC, p.name'
)->fetchAll();

$pageTitle = 'Dashboard';
$pageIntro = 'Totals for the catalog, items that need replenishment, and the latest stock movements.';
$active = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="toolbar no-print">
    <?php if (is_admin()): ?>
        <a class="btn btn-primary" href="products.php">Manage products</a>
    <?php endif; ?>
    <a class="btn btn-outline-primary" href="stock.php">Record stock</a>
    <a class="btn btn-outline-primary" href="transactions.php">View history</a>
</div>

<section class="overview">
    <div class="overview-main">
        <p>Value of stock on hand</p>
        <p class="overview-figure"><?= e(money($stats['inventory_value'])) ?></p>
        <p><?= number_format((int) $stats['product_count']) ?> products from <?= number_format((int) $stats['supplier_count']) ?> suppliers.</p>
    </div>
    <ul class="overview-side">
        <li>
            <strong><?= number_format((int) $stats['product_count']) ?></strong>
            <span>Products</span>
        </li>
        <li>
            <strong><?= number_format((int) $stats['total_units']) ?></strong>
            <span>Units on hand</span>
        </li>
        <li class="<?= (int) $stats['low_count'] > 0 ? 'is-alert' : '' ?>">
            <strong><?= number_format((int) $stats['low_count']) ?></strong>
            <span>Below minimum</span>
        </li>
        <li>
            <strong><?= number_format((int) $stats['supplier_count']) ?></strong>
            <span>Suppliers</span>
        </li>
    </ul>
</section>

<div class="row g-4">
    <div class="col-lg-7">
        <section class="card">
            <div class="card-body">
                <h2 class="h5">Recent transactions</h2>
                <div class="table-responsive">
                    <table class="table ledger-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Product</th>
                                <th>Type</th>
                                <th>Qty</th>
                                <th>By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$recent): ?>
                                <tr><td colspan="5" class="text-secondary">No stock movements have been recorded yet.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($recent as $row): ?>
                                <tr>
                                    <td>
                                        <div><?= e(date('j M Y', strtotime($row['created_at']))) ?></div>
                                        <div class="shortage-code"><?= e(date('g:i A', strtotime($row['created_at']))) ?></div>
                                    </td>
                                    <td class="name-cell">
                                        <div class="fw-semibold"><?= e($row['product_name']) ?></div>
                                        <div class="shortage-code"><?= e($row['code']) ?></div>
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
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="card">
            <div class="card-body">
                <h2 class="h5">Below minimum</h2>
                <?php if (!$lowItems): ?>
                    <p class="text-secondary mb-0">Every product is at or above its minimum level.</p>
                <?php else: ?>
                    <?php foreach ($lowItems as $item): ?>
                        <?php
                        $minimum = max(1, (int) $item['min_stock']);
                        $fill = (int) max(4, min(100, round(((int) $item['quantity'] / $minimum) * 100)));
                        $short = (int) $item['min_stock'] - (int) $item['quantity'];
                        ?>
                        <div class="shortage">
                            <div class="shortage-top">
                                <div>
                                    <strong><?= e($item['name']) ?></strong>
                                    <div class="shortage-code"><?= e($item['code']) ?>, <?= e($item['category_name']) ?></div>
                                </div>
                                <div class="shortage-count">
                                    <?= (int) $item['quantity'] ?> / <?= (int) $item['min_stock'] ?>
                                    <div><b>Short <?= $short ?></b></div>
                                </div>
                            </div>
                            <div class="shortage-track" aria-hidden="true"><span style="width: <?= $fill ?>%"></span></div>
                            <a href="stock.php?product=<?= (int) $item['id'] ?>">Receive stock</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
