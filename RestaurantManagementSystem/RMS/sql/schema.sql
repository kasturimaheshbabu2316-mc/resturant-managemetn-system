-- Restaurant Management System Database Schema (Phases 0 - 5)
-- Supports login, register, dynamic products, sales, sale_items, settings, and reservations

PRAGMA foreign_keys = ON;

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
