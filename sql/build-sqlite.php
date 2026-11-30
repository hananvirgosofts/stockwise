<?php

// Builds sql/stockwise.sqlite for the Vercel demo. Local use still imports sql/stockwise.sql into MySQL.

$target = __DIR__ . '/stockwise.sqlite';
if (is_file($target)) {
    unlink($target);
}

$pdo = new PDO('sqlite:' . $target, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(<<<'SQL'
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'staff' CHECK (role IN ('admin', 'staff')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    description TEXT NULL
);
CREATE TABLE suppliers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_name TEXT NOT NULL,
    contact_person TEXT NOT NULL,
    phone TEXT NOT NULL,
    email TEXT NOT NULL,
    address TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    supplier_id INTEGER NULL,
    name TEXT NOT NULL,
    code TEXT NOT NULL UNIQUE,
    unit_price REAL NOT NULL DEFAULT 0,
    quantity INTEGER NOT NULL DEFAULT 0,
    min_stock INTEGER NOT NULL DEFAULT 0,
    unit TEXT NOT NULL DEFAULT 'pcs',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories (id),
    FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE SET NULL
);
CREATE TABLE transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    supplier_id INTEGER NULL,
    type TEXT NOT NULL CHECK (type IN ('in', 'out')),
    quantity INTEGER NOT NULL,
    note TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products (id),
    FOREIGN KEY (user_id) REFERENCES users (id),
    FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE SET NULL
);
CREATE INDEX idx_transactions_created ON transactions (created_at);
SQL);

$users = $pdo->prepare('INSERT INTO users (id, name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, ?)');
$users->execute([1, 'Ali Raza', 'admin@stockwise.test', '$2y$12$uCojVS1U2EiIqERp7dzEq.SUldyyzQLWvzYOcoJwh/oJE1C.WIhqy', 'admin', '2026-09-01 09:00:00']);
$users->execute([2, 'Sana Iqbal', 'staff@stockwise.test', '$2y$12$PJpQFnEAX5bpNX0MXOIDVOLLxT3tChbNkG0pZQrhSGSV4l9yZUCBa', 'staff', '2026-09-01 09:10:00']);

$categories = $pdo->prepare('INSERT INTO categories (id, name, description) VALUES (?, ?, ?)');
$categories->execute([1, 'Stationery', 'Paper, pens, and classroom supplies']);
$categories->execute([2, 'Lab Supplies', 'Consumables used in university laboratories']);
$categories->execute([3, 'Electronics', 'Cables and small computer accessories']);
$categories->execute([4, 'Cleaning', 'Sanitizer and general cleaning items']);

$suppliers = $pdo->prepare('INSERT INTO suppliers (id, company_name, contact_person, phone, email, address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
$suppliers->execute([1, 'Bhakkar Office Mart', 'Hassan Raza', '0453-920014', 'orders@bhakkarofficemart.test', 'College Road, Bhakkar', '2026-09-05 10:00:00']);
$suppliers->execute([2, 'Punjab Lab Traders', 'Ayesha Khan', '0453-511208', 'sales@punjablabtraders.test', 'GT Road, Darya Khan', '2026-09-05 10:15:00']);
$suppliers->execute([3, 'TechHouse Supplies', 'Bilal Ahmed', '0300-1234567', 'hello@techhouse.test', 'Satellite Town, Bhakkar', '2026-09-06 11:00:00']);

$products = $pdo->prepare('INSERT INTO products (id, category_id, supplier_id, name, code, unit_price, quantity, min_stock, unit, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
foreach ([
    [1, 1, 1, 'A4 Paper Ream', 'STAT-001', 850.00, 40, 15, 'ream', '2026-10-02 09:15:00'],
    [2, 1, 1, 'Ballpoint Pens Box', 'STAT-002', 320.00, 8, 20, 'box', '2026-10-03 10:00:00'],
    [3, 2, 2, 'Disposable Gloves', 'LAB-001', 1450.00, 5, 12, 'box', '2026-10-05 09:40:00'],
    [4, 2, 2, 'Glass Beaker 250ml', 'LAB-002', 280.00, 30, 10, 'pcs', '2026-10-06 12:00:00'],
    [5, 3, 3, 'USB-C Cable', 'ELEC-001', 650.00, 4, 8, 'pcs', '2026-10-08 14:25:00'],
    [6, 4, 1, 'Hand Sanitizer 500ml', 'CLN-001', 420.00, 25, 10, 'bottle', '2026-10-09 11:30:00'],
    [7, 1, 1, 'Whiteboard Marker', 'STAT-003', 90.00, 14, 15, 'pcs', '2026-10-11 09:00:00'],
    [8, 3, 3, 'Ethernet Cable 2m', 'ELEC-002', 550.00, 16, 6, 'pcs', '2026-11-04 10:20:00'],
] as $row) {
    $row[] = $row[9];
    $products->execute($row);
}

$transactions = $pdo->prepare('INSERT INTO transactions (product_id, user_id, supplier_id, type, quantity, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
foreach ([
    [1, 1, 1, 'in', 50, 'Opening purchase', '2026-10-02 09:15:00'],
    [1, 2, null, 'out', 10, 'Issued to admin office', '2026-10-20 11:05:00'],
    [2, 1, 1, 'in', 24, 'Opening purchase', '2026-10-03 10:00:00'],
    [2, 2, null, 'out', 16, 'Issued to exam cell', '2026-11-02 13:20:00'],
    [3, 1, 2, 'in', 18, 'Lab order', '2026-10-05 09:40:00'],
    [3, 2, null, 'out', 13, 'Issued to chemistry lab', '2026-11-10 15:10:00'],
    [4, 1, 2, 'in', 36, 'Opening purchase', '2026-10-06 12:00:00'],
    [4, 2, null, 'out', 6, 'Issued to physics lab', '2026-10-28 10:15:00'],
    [5, 1, 3, 'in', 12, 'Opening purchase', '2026-10-08 14:25:00'],
    [5, 2, null, 'out', 8, 'Issued to computer lab', '2026-11-12 09:50:00'],
    [6, 1, 1, 'in', 30, 'Opening purchase', '2026-10-09 11:30:00'],
    [6, 1, null, 'out', 5, 'Washroom refill', '2026-11-01 16:00:00'],
    [7, 1, 1, 'in', 20, 'Opening purchase', '2026-10-11 09:00:00'],
    [7, 2, null, 'out', 6, 'Issued to classrooms', '2026-11-08 12:40:00'],
    [8, 1, 3, 'in', 16, 'Network lab stock', '2026-11-04 10:20:00'],
] as $row) {
    $transactions->execute($row);
}

$count = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
if ($count !== 8) {
    fwrite(STDERR, "Expected 8 products, found {$count}\n");
    exit(1);
}

echo "Wrote {$target}\n";
