<?php
/**
 * Database initialization, migrations, dynamic menu catalog, billing engine,
 * CSRF protection, and RBAC helpers for Restaurant Management System (Phases 0-5).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

define('DEFAULT_FOOD_TAX_PERCENT', 0.35);
define('MAX_ITEM_QTY', 9999);

/**
 * Built-in seed catalog matching project documentation Section 8.
 */
function get_seed_products(): array
{
    return [
        ['slug' => 'fish', 'name' => 'FISH', 'category' => 'Food', 'unit_price' => 50.00, 'stock_qty' => 200],
        ['slug' => 'cheese_burger', 'name' => 'CHEESE BURGER', 'category' => 'Food', 'unit_price' => 50.00, 'stock_qty' => 150],
        ['slug' => 'ham_burger', 'name' => 'HAM BURGER', 'category' => 'Food', 'unit_price' => 50.00, 'stock_qty' => 150],
        ['slug' => 'filet_meal', 'name' => 'FILET MEAL', 'category' => 'Food', 'unit_price' => 60.00, 'stock_qty' => 120],
        ['slug' => 'burger_meal', 'name' => 'BURGER MEAL', 'category' => 'Food', 'unit_price' => 45.00, 'stock_qty' => 140],
        ['slug' => 'chicken_burger', 'name' => 'CHICKEN BURGER', 'category' => 'Food', 'unit_price' => 70.00, 'stock_qty' => 130],
        ['slug' => 'chicken_legend', 'name' => 'CHICKEN LEGEND', 'category' => 'Food', 'unit_price' => 70.00, 'stock_qty' => 110],
        ['slug' => 'chicken_nuggets', 'name' => 'CHICKEN NUGGETS', 'category' => 'Food', 'unit_price' => 80.00, 'stock_qty' => 120],
        ['slug' => 'tea', 'name' => 'TEA', 'category' => 'Drinks', 'unit_price' => 10.00, 'stock_qty' => 300],
        ['slug' => 'coffee', 'name' => 'COFFEE', 'category' => 'Drinks', 'unit_price' => 10.00, 'stock_qty' => 300],
        ['slug' => 'orange', 'name' => 'ORANGE', 'category' => 'Drinks', 'unit_price' => 30.00, 'stock_qty' => 200],
        ['slug' => 'cola', 'name' => 'COLA', 'category' => 'Drinks', 'unit_price' => 20.00, 'stock_qty' => 250],
        ['slug' => 'ice_tea', 'name' => 'ICE TEA', 'category' => 'Drinks', 'unit_price' => 40.00, 'stock_qty' => 250],
    ];
}

/**
 * Get SQLite PDO connection with busy_timeout and foreign_keys enabled.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dataDir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0777, true);
    }

    $dbPath = $dataDir . DIRECTORY_SEPARATOR . 'restaurant.db';
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_TIMEOUT => 5,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    initialize_schema($pdo);
    return $pdo;
}

/**
 * Helper to check if a column exists on a SQLite table.
 */
function table_has_column(PDO $pdo, string $table, string $column): bool
{
    $cols = $pdo->query("PRAGMA table_info($table)")->fetchAll();
    foreach ($cols as $col) {
        if (strcasecmp($col['name'], $column) === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Create tables, run safe migrations for existing DBs, and seed defaults atomically.
 */
function initialize_schema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE COLLATE NOCASE,
            password TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'cashier'
        );

        CREATE TABLE IF NOT EXISTS register (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            username TEXT NOT NULL UNIQUE COLLATE NOCASE,
            password TEXT NOT NULL,
            phone TEXT NOT NULL,
            email TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'cashier',
            reg_date TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS products (
            product_id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT UNIQUE,
            name TEXT NOT NULL,
            category TEXT NOT NULL CHECK (category IN ('Food', 'Drinks')),
            unit_price REAL NOT NULL DEFAULT 0.00,
            stock_qty INTEGER NOT NULL DEFAULT 100,
            low_stock_threshold INTEGER NOT NULL DEFAULT 15,
            is_active INTEGER NOT NULL DEFAULT 1,
            updated_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS sales (
            customer_id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_name TEXT NOT NULL,
            fish INTEGER NOT NULL DEFAULT 0,
            cheese_burger INTEGER NOT NULL DEFAULT 0,
            ham_burger INTEGER NOT NULL DEFAULT 0,
            filet_meal INTEGER NOT NULL DEFAULT 0,
            burger_meal INTEGER NOT NULL DEFAULT 0,
            chicken_burger INTEGER NOT NULL DEFAULT 0,
            chicken_legend INTEGER NOT NULL DEFAULT 0,
            chicken_nuggets INTEGER NOT NULL DEFAULT 0,
            tea INTEGER NOT NULL DEFAULT 0,
            coffee INTEGER NOT NULL DEFAULT 0,
            orange INTEGER NOT NULL DEFAULT 0,
            cola INTEGER NOT NULL DEFAULT 0,
            ice_tea INTEGER NOT NULL DEFAULT 0,
            cost_of_drinks REAL NOT NULL DEFAULT 0.00,
            cost_of_meal REAL NOT NULL DEFAULT 0.00,
            sub_total REAL NOT NULL DEFAULT 0.00,
            tax_rate REAL NOT NULL DEFAULT 0.35,
            tax REAL NOT NULL DEFAULT 0.00,
            total REAL NOT NULL DEFAULT 0.00,
            order_source TEXT NOT NULL DEFAULT 'POS',
            created_by TEXT DEFAULT NULL,
            sale_date TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS sale_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            sale_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            item_name TEXT NOT NULL,
            category TEXT NOT NULL,
            quantity INTEGER NOT NULL DEFAULT 0,
            unit_price REAL NOT NULL DEFAULT 0.00,
            line_total REAL NOT NULL DEFAULT 0.00,
            FOREIGN KEY (sale_id) REFERENCES sales(customer_id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(product_id)
        );

        CREATE TABLE IF NOT EXISTS reservations (
            reservation_id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_name TEXT NOT NULL,
            phone TEXT NOT NULL,
            table_number INTEGER NOT NULL,
            party_size INTEGER NOT NULL DEFAULT 2,
            booking_date TEXT NOT NULL,
            expected_date TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'Pending',
            created_by TEXT DEFAULT NULL,
            created_at TEXT NOT NULL
        );
    ");

    // Safe forward migrations for existing databases
    if (!table_has_column($pdo, 'login', 'role')) {
        $pdo->exec("ALTER TABLE login ADD COLUMN role TEXT NOT NULL DEFAULT 'cashier'");
    }
    if (!table_has_column($pdo, 'register', 'role')) {
        $pdo->exec("ALTER TABLE register ADD COLUMN role TEXT NOT NULL DEFAULT 'cashier'");
    }
    if (!table_has_column($pdo, 'sales', 'tax_rate')) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN tax_rate REAL NOT NULL DEFAULT 0.35");
    }
    if (!table_has_column($pdo, 'sales', 'order_source')) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN order_source TEXT NOT NULL DEFAULT 'POS'");
    }
    if (!table_has_column($pdo, 'sales', 'created_by')) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN created_by TEXT DEFAULT NULL");
    }

    $pdo->beginTransaction();
    try {
        // Seed default settings
        $pdo->exec("
            INSERT OR IGNORE INTO settings (setting_key, setting_value) VALUES
            ('food_tax_percent', '0.35'),
            ('restaurant_name', 'Restaurant Management System');
        ");

        // Seed default admin account with RBAC role
        $seedUsers = [
            ['mahesh', 'admin'],
        ];
        $stmtUser = $pdo->prepare("INSERT OR IGNORE INTO login (username, password, role) VALUES (?, ?, ?)");
        foreach ($seedUsers as [$uname, $role]) {
            $stmtUser->execute([$uname, password_hash('123456', PASSWORD_DEFAULT), $role]);
        }
        $pdo->exec("UPDATE login SET role = 'admin' WHERE LOWER(username) = 'mahesh' AND role = 'cashier'");

        // Seed default 13 menu products
        $prodCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        if ($prodCount === 0) {
            $now = date('d-m-Y H:i:s');
            $stmtProd = $pdo->prepare("
                INSERT OR IGNORE INTO products (slug, name, category, unit_price, stock_qty, low_stock_threshold, is_active, updated_at)
                VALUES (?, ?, ?, ?, ?, 15, 1, ?)
            ");
            foreach (get_seed_products() as $p) {
                $stmtProd->execute([$p['slug'], $p['name'], $p['category'], $p['unit_price'], $p['stock_qty'], $now]);
            }
        }

        // Seed sample sale if empty
        $salesCount = (int)$pdo->query("SELECT COUNT(*) FROM sales")->fetchColumn();
        if ($salesCount === 0) {
            $stmtSale = $pdo->prepare("
                INSERT INTO sales (
                    customer_name, fish, chicken_nuggets, ice_tea,
                    cost_of_drinks, cost_of_meal, sub_total, tax_rate, tax, total,
                    order_source, created_by, sale_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'POS', 'mahesh', ?)
            ");
            $stmtSale->execute(['Mahesh Babu', 100, 10, 178, 7120.00, 5800.00, 12920.00, 0.35, 45.22, 12965.22, date('d-m-Y H:i:s')]);
        }

        // Backfill sale_items for any legacy sales rows that have no child sale_items yet
        $orphanSales = $pdo->query("
            SELECT s.* FROM sales s
            LEFT JOIN sale_items si ON si.sale_id = s.customer_id
            WHERE si.id IS NULL
        ")->fetchAll();
        if (!empty($orphanSales)) {
            $productsBySlug = [];
            foreach ($pdo->query("SELECT * FROM products WHERE slug IS NOT NULL")->fetchAll() as $p) {
                $productsBySlug[$p['slug']] = $p;
            }
            $insItem = $pdo->prepare("
                INSERT INTO sale_items (sale_id, product_id, item_name, category, quantity, unit_price, line_total)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($orphanSales as $sale) {
                foreach ($productsBySlug as $slug => $prod) {
                    $qty = isset($sale[$slug]) ? (int)$sale[$slug] : 0;
                    if ($qty > 0) {
                        $lineTotal = round($qty * (float)$prod['unit_price'], 2);
                        $insItem->execute([
                            $sale['customer_id'],
                            $prod['product_id'],
                            $prod['name'],
                            $prod['category'],
                            $qty,
                            $prod['unit_price'],
                            $lineTotal,
                        ]);
                    }
                }
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Retrieve setting value with fallback default.
 */
function get_setting(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? (string)$val : $default;
}

/**
 * Retrieve active tax percent (e.g. 0.35).
 */
function get_tax_percent(PDO $pdo): float
{
    $raw = get_setting($pdo, 'food_tax_percent', (string)DEFAULT_FOOD_TAX_PERCENT);
    $val = (float)$raw;
    return ($val >= 0 && $val <= 100) ? $val : DEFAULT_FOOD_TAX_PERCENT;
}

/**
 * Fetch products from database (active only by default).
 */
function get_products(PDO $pdo, bool $activeOnly = true): array
{
    $sql = $activeOnly
        ? "SELECT * FROM products WHERE is_active = 1 ORDER BY category DESC, product_id ASC"
        : "SELECT * FROM products ORDER BY is_active DESC, category DESC, product_id ASC";
    return $pdo->query($sql)->fetchAll();
}

/**
 * Calculate dynamic bill using integer paise math to eliminate floating-point drift.
 */
function calculate_dynamic_bill(array $products, array $qtyByProductId, float $taxPercent): array
{
    $mealPaise = 0;
    $drinksPaise = 0;
    $lines = [];

    foreach ($products as $prod) {
        $pid = (int)$prod['product_id'];
        $rawQty = $qtyByProductId[$pid] ?? 0;
        $qty = max(0, min(MAX_ITEM_QTY, (int)$rawQty));
        if ($qty === 0) {
            continue;
        }
        $unitPaise = (int)round(((float)$prod['unit_price']) * 100);
        $linePaise = $qty * $unitPaise;
        if ($prod['category'] === 'Drinks') {
            $drinksPaise += $linePaise;
        } else {
            $mealPaise += $linePaise;
        }
        $lines[] = [
            'product_id' => $pid,
            'slug' => $prod['slug'] ?? null,
            'item_name' => $prod['name'],
            'category' => $prod['category'],
            'quantity' => $qty,
            'unit_price' => round($unitPaise / 100, 2),
            'line_total' => round($linePaise / 100, 2),
        ];
    }

    $subTotalPaise = $mealPaise + $drinksPaise;
    $taxPaise = (int)round(($subTotalPaise * $taxPercent) / 100);
    $totalPaise = $subTotalPaise + $taxPaise;

    return [
        'lines' => $lines,
        'cost_of_drinks' => round($drinksPaise / 100, 2),
        'cost_of_meal' => round($mealPaise / 100, 2),
        'sub_total' => round($subTotalPaise / 100, 2),
        'tax_rate' => round($taxPercent, 2),
        'tax' => round($taxPaise / 100, 2),
        'total' => round($totalPaise / 100, 2),
    ];
}

/**
 * Format numeric amount in Indian Rupees.
 */
function format_inr(float $amount): string
{
    return '₹ ' . number_format($amount, 2);
}

/**
 * CSRF token helpers.
 */
function csrf_token(): string
{
    if (empty($_SESSION['rms_csrf'])) {
        $_SESSION['rms_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['rms_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && !empty($_SESSION['rms_csrf']) && hash_equals($_SESSION['rms_csrf'], $token);
}

/**
 * Auth & RBAC helpers.
 */
function current_user_role(): string
{
    return $_SESSION['rms_role'] ?? 'cashier';
}

function has_role(array $allowedRoles): bool
{
    return in_array(current_user_role(), $allowedRoles, true);
}

function require_auth(): void
{
    if (empty($_SESSION['rms_user'])) {
        header('Location: login.php');
        exit;
    }
}

function require_role(array $allowedRoles): void
{
    require_auth();
    if (!has_role($allowedRoles)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Access Denied</title><link rel="stylesheet" href="assets/css/style.css"></head><body class="pos-wrapper"><div class="customers-card"><h1 style="color:#ef5350;">403 — Access Denied</h1><p>Your role (<strong>' . htmlspecialchars(current_user_role()) . '</strong>) does not have permission to access this section.</p><a href="pos.php" class="btn-primary-amber">Back to POS</a></div></body></html>';
        exit;
    }
}
?>
