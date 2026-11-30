# StockWise

Inventory and supplier management for a shop, university lab, or department store.

**Course:** Web Technologies  
**Student:** Ali Raza (COMPF24BSR10)  
**Department:** CS & IT, Thal University Bhakkar

The app is HTML, CSS, JavaScript, Bootstrap 5, PHP, and MySQL. Administrators manage products, categories, suppliers, users, and reports. Inventory staff record stock in and stock out and review quantities and history.

## Run it with XAMPP

1. Install XAMPP and start **Apache** and **MySQL**.
2. Copy this folder into the XAMPP web root, for example `C:\xampp\htdocs\stockwise`.
3. Open phpMyAdmin and import [`sql/stockwise.sql`](sql/stockwise.sql). Importing again drops and recreates the `stockwise` database.
4. If MySQL is not `localhost` port `3306`, user `root`, with an empty password, edit [`config/db.php`](config/db.php).
5. Visit `http://localhost/stockwise/`.

On macOS with XAMPP the web root is often `/Applications/XAMPP/htdocs`.

## Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Administrator | admin@stockwise.test | admin123 |
| Inventory staff | staff@stockwise.test | staff123 |

## What each role can do

- **Administrator:** dashboard, products, categories, suppliers, stock in/out, transaction history, reports, and user accounts.
- **Inventory staff:** dashboard, product list, stock in/out, and transaction history.

Stock out is rejected when the quantity is higher than the amount on hand. A product is low stock when the quantity on hand is below its minimum level. Opening quantities on new products are stored as a stock-in transaction so the history stays complete.

## Project files

- `config/db.php` — MySQL connection
- `includes/` — login checks, shared layout, and stock calculations
- `sql/stockwise.sql` — tables and sample data
- `assets/` — Bootstrap, styles, and the small script for delete confirmation and stock hints
