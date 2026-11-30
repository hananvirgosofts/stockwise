<?php

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function e_or_dash(?string $value): string
{
    $value = trim((string) $value);
    return $value === '' ? '—' : e($value);
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}

function money($amount): string
{
    return 'Rs. ' . number_format((float) $amount, 2);
}

function format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $time = strtotime($value);
    return $time === false ? $value : date('d M Y, h:i A', $time);
}

function role_label(string $role): string
{
    return $role === 'admin' ? 'Administrator' : 'Inventory staff';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function render_flash(): void
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type = (string) ($flash['type'] ?? 'info');
    if (!in_array($type, ['success', 'danger', 'warning', 'info'], true)) {
        $type = 'info';
    }

    echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">';
    echo e((string) ($flash['message'] ?? ''));
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    echo '</div>';
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_string(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function post_raw(string $key): string
{
    return (string) ($_POST[$key] ?? '');
}

function valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date instanceof DateTime && $date->format('Y-m-d') === $value;
}

function like_contains(string $value): string
{
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    return '%' . $escaped . '%';
}

function selected_attr($current, $value): string
{
    return (string) $current === (string) $value ? ' selected' : '';
}

function invalid_class(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

function field_error(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    $sent = (string) ($_POST['csrf'] ?? '');
    $known = (string) ($_SESSION['csrf'] ?? '');
    return $known !== '' && hash_equals($known, $sent);
}

function require_csrf(): void
{
    if (!csrf_ok()) {
        flash('danger', 'The form expired. Please try again.');
        redirect('dashboard.php');
    }
}

function low_stock(array $product): bool
{
    return (int) $product['quantity'] < (int) $product['min_stock'];
}

function apply_stock_movement(
    PDO $pdo,
    int $productId,
    int $userId,
    string $type,
    int $quantity,
    ?int $supplierId,
    ?string $note
): void {
    if ($type !== 'in' && $type !== 'out') {
        throw new RuntimeException('Choose stock in or stock out.');
    }
    if ($quantity < 1) {
        throw new RuntimeException('Quantity must be at least 1.');
    }

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $lock = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $stmt = $pdo->prepare('SELECT id, quantity, unit FROM products WHERE id = ?' . $lock);
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) {
            throw new RuntimeException('Product not found.');
        }

        $current = (int) $product['quantity'];
        if ($type === 'out' && $quantity > $current) {
            $unit = (string) $product['unit'];
            throw new RuntimeException('Only ' . $current . ' ' . $unit . ' are available.');
        }

        $newQuantity = $type === 'in' ? $current + $quantity : $current - $quantity;
        $update = $pdo->prepare('UPDATE products SET quantity = ? WHERE id = ?');
        $update->execute([$newQuantity, $productId]);

        $cleanNote = $note !== null ? trim($note) : '';
        $insert = $pdo->prepare(
            'INSERT INTO transactions (product_id, user_id, supplier_id, type, quantity, note)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $productId,
            $userId,
            $supplierId,
            $type,
            $quantity,
            $cleanNote === '' ? null : $cleanNote,
        ]);

        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $exception) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
