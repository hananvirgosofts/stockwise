<?php

require_login();

$user = current_user();
$active = $active ?? '';
$pageTitle = $pageTitle ?? 'StockWise';
$lowStockCount = (int) db()->query('SELECT COUNT(*) FROM products WHERE quantity < min_stock')->fetchColumn();

if (!function_exists('stockwise_nav_items')) {
    function stockwise_nav_items(): array
    {
        $items = [
            ['href' => 'dashboard.php', 'key' => 'dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
            ['href' => 'products.php', 'key' => 'products', 'icon' => 'bi-box-seam', 'label' => 'Products'],
        ];
        if (is_admin()) {
            $items[] = ['href' => 'categories.php', 'key' => 'categories', 'icon' => 'bi-tags', 'label' => 'Categories'];
            $items[] = ['href' => 'suppliers.php', 'key' => 'suppliers', 'icon' => 'bi-truck', 'label' => 'Suppliers'];
        }
        $items[] = ['href' => 'stock.php', 'key' => 'stock', 'icon' => 'bi-arrow-left-right', 'label' => 'Stock In / Out'];
        $items[] = ['href' => 'transactions.php', 'key' => 'transactions', 'icon' => 'bi-clock-history', 'label' => 'Transactions'];
        if (is_admin()) {
            $items[] = ['href' => 'reports.php', 'key' => 'reports', 'icon' => 'bi-bar-chart', 'label' => 'Reports'];
            $items[] = ['href' => 'users.php', 'key' => 'users', 'icon' => 'bi-people', 'label' => 'Users'];
        }
        return $items;
    }

    function render_sidebar_contents(): void
    {
        global $active, $lowStockCount;
        ?>
        <a class="brand" href="dashboard.php">
            <span class="brand-mark">SW</span>
            <span>
                <strong>StockWise</strong>
                <small>Stockroom</small>
            </span>
        </a>
        <nav class="side-nav">
            <?php foreach (stockwise_nav_items() as $item): ?>
                <a class="side-link<?= $active === $item['key'] ? ' active' : '' ?>" href="<?= e($item['href']) ?>">
                    <i class="bi <?= e($item['icon']) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                    <?php if ($item['key'] === 'dashboard' && $lowStockCount > 0): ?>
                        <span class="nav-badge"><?= (int) $lowStockCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <form method="post" action="logout.php" class="side-logout">
            <?= csrf_field() ?>
            <button type="submit" class="side-link">
                <i class="bi bi-box-arrow-right"></i>
                <span>Log out</span>
            </button>
        </form>
        <?php
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · StockWise</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar d-none d-lg-flex">
        <?php render_sidebar_contents(); ?>
    </aside>
    <div class="offcanvas offcanvas-start sidebar-mobile d-lg-none" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel">
        <div class="offcanvas-header">
            <h2 class="visually-hidden" id="mobileNavLabel">Menu</h2>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body sidebar-body d-flex flex-column">
            <?php render_sidebar_contents(); ?>
        </div>
    </div>
    <?php
    $nameParts = preg_split('/\s+/', trim((string) $user['name'])) ?: [];
    $initials = '';
    foreach (array_slice($nameParts, 0, 2) as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    ?>
    <div class="main">
        <header class="topbar">
            <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-controls="mobileNav">
                <i class="bi bi-list"></i>
                <span class="visually-hidden">Open menu</span>
            </button>
            <div class="topbar-date"><?= e(date('l, j F Y')) ?></div>
            <div class="topbar-user ms-auto">
                <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
                <div class="text-end">
                    <div class="fw-semibold"><?= e($user['name']) ?></div>
                    <div class="small text-secondary"><?= e(role_label($user['role'])) ?></div>
                </div>
            </div>
        </header>
        <main class="content">
            <?php render_flash(); ?>
            <div class="page-head">
                <h1><?= e($pageTitle) ?></h1>
                <?php if (!empty($pageIntro)): ?>
                    <p class="page-intro"><?= e($pageIntro) ?></p>
                <?php endif; ?>
            </div>
