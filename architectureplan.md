# Restaurant Management System — Architecture Plan

This architecture plan translates the requirements, system design, and constraints in [problemstatement.md](problemstatement.md) into a clear technical blueprint, covering both the original Microsoft Access/VBA specification and the runnable PHP + SQLite implementation in `doc/RestaurantManagementSystem/RMS/`.

---

## 1. System Overview & Architectural Style

The system is a lightweight, single-station **client-server / monolithic desktop-style application** designed to replace manual billing in small and mid-sized restaurants.

It enforces separation between two functional zones:

1. **Administrator / Staff Zone:** Authentication (`login`), member registration (`register`), record management (`Save`, `Delete`, `Next`/`Previous`), ribbon/design-lock controls, and menu/product administration.
2. **Billing / Customer-Facing Zone:** Fast item quantity entry (8 food items + 5 drink items), automatic meal/drink/subtotal/tax/grand-total calculation, a built-in scientific `Calculator`, and a `Customer Details` sales view.

### Architecture Layers

```text
+-------------------------------------------------------------------+
|                     Presentation Layer (UI)                       |
|  Welcome -> Login / Register -> Restaurant POS <-> Calculator     |
|                                      |                            |
|                                      v                            |
|                               Customer Details                    |
+-------------------------------------------------------------------+
|                   Application & Validation Layer                  |
|  - Session / Access Control        - Numeric Input Validation     |
|  - Bill & Tax Calculation Engine   - Record Navigation (CRUD)     |
+-------------------------------------------------------------------+
|                        Persistence Layer                          |
|     Relational Database: login | register | sales | (products)    |
+-------------------------------------------------------------------+
```

---

## 2. Application Flow & Navigation Architecture

```mermaid
flowchart LR
    W["Welcome Screen (index.php)"] --> L["Member Login (login.php)"]
    W --> R["Register Form (register.php)"]
    L -->|Register New| R
    R -->|Sign In| L
    L -->|Authenticated| POS["Restaurant Billing POS (pos.php)"]
    POS <--> CALC["Calculator (calculator.php)"]
    POS <--> CUST["Customer Details (customers.php)"]
    POS -->|Exit Confirmation| OUT["Logout / Welcome"]
```

- **Entry Guard:** Only authenticated users (`login` or `register`) can reach `pos.php`, `calculator.php`, or `customers.php`.
- **Ribbon / Design Lock:** `Enable Ribbon` and `Disable Ribbon` controls prevent operators from altering layouts or navigating outside the billing workflow during peak service.
- **Exit Confirmation:** Clicking `Exit` prompts for confirmation (`"Confirm if you want to exit?"`) before closing the session.

---

## 3. Database Architecture

### 3.1 Core Tables (Current Scope)

```mermaid
erDiagram
    LOGIN {
        int id PK
        string username UK
        string password
    }
    REGISTER {
        int id PK
        string full_name
        string username UK
        string password
        string phone
        string email
        string reg_date
    }
    SALES {
        int customer_id PK
        string customer_name
        int fish
        int cheese_burger
        int ham_burger
        int filet_meal
        int burger_meal
        int chicken_burger
        int chicken_legend
        int chicken_nuggets
        int tea
        int coffee
        int orange
        int cola
        int ice_tea
        decimal cost_of_drinks
        decimal cost_of_meal
        decimal sub_total
        decimal tax
        decimal total
        string sale_date
    }
```

| Table | Primary Key | Purpose |
| --- | --- | --- |
| `login` | `id` | Stores authorised staff/admin login credentials (seeded admin: `mahesh`). |
| `register` | `id` | Stores newly registered member profiles (`full_name`, `username`, `password`, `phone`, `email`, `reg_date`). |
| `sales` | `customer_id` | Stores item quantities, calculated drink/meal costs, subtotal, tax, grand total, and sale timestamp. |

### 3.2 Recommended Extension Table (Phase 2 — Section 12)

To eliminate hard-coded prices in code and satisfy the admin objective of adding/editing/deleting menu items dynamically:

| Table | Columns | Purpose |
| --- | --- | --- |
| `products` | `product_id (PK)`, `name`, `category (Food / Drinks)`, `unit_price`, `is_active`, `updated_at` | Central source of truth for menu items and prices; allows admin CRUD without code edits. |
| `sale_items` | `id (PK)`, `sale_id (FK -> sales.customer_id)`, `product_id (FK -> products.product_id)`, `quantity`, `unit_price`, `line_total` | Normalised line items supporting unlimited dynamic menu items. |

---

## 4. Module Breakdown

| Module | Implementation (`RMS/`) | Responsibilities |
| --- | --- | --- |
| **Welcome Form** | `index.php` | Application entry point displaying welcome message and routing to Login or Registration. |
| **Login Form** | `login.php` | Validates username/password against hashed credentials in `login` and `register`; initializes authenticated session. |
| **Register Form** | `register.php` | Collects `FullName`, `UserName`, `EMAIL`, `PASSWORD`, `PHONE`, auto-populates `REG_DATE`, checks uniqueness, and hashes passwords. |
| **Restaurant Billing POS** | `pos.php` | Captures `customer_name` and quantities for 8 food + 5 drink items; executes `COST OF ALL ITEMS`, `Save`, `New Sales`, `Previous Record`, `Next Record`, `Delete`, `Undo`, `Enable/Disable Ribbon`, and `Exit`. |
| **Calculator Form** | `calculator.php` | Provides digits `0-9`, `.`, `<X` (backspace), `C` (clear), `±`, `+`, `-`, `*`, `/`, `Mod`, `Sqr`, `Sin`, `Cos`, `Tan`, `=`, and `Back`. |
| **Customer View Form** | `customers.php` | Tabular customer/sales summary (`CUSTOMER ID`, `CUSTOMER NAME`, `COST OF DRINKS`, `COST OF MEAL`, `TAX`, `TOTAL`, `DATE`) with click-to-open into POS. |
| **Data & Pricing Core** | `db.php`, `sql/schema.sql` | Database initialization, menu catalog definition, centralized `calculate_bill()` engine, currency formatting, and `require_auth()` guard. |

---

## 5. Billing, Pricing & Tax Engine

### 5.1 Menu Catalog (Section 8)

| Category | Item | Unit Price (₹) |
| --- | --- | --- |
| Food | Fish | 50.00 |
| Food | Cheese Burger | 50.00 |
| Food | Ham Burger | 50.00 |
| Food | Filet Meal | 60.00 |
| Food | Burger Meal | 45.00 |
| Food | Chicken Burger | 70.00 |
| Food | Chicken Legend | 70.00 |
| Food | Chicken Nuggets | 80.00 |
| Drinks | Tea | 10.00 |
| Drinks | Coffee | 10.00 |
| Drinks | Cola | 20.00 |
| Drinks | Orange | 30.00 |
| Drinks | Ice Tea | 40.00 |

### 5.2 Calculation Pipeline

```text
Cost of Meal   = SUM(food_qty[i] * food_price[i])
Cost of Drinks = SUM(drink_qty[j] * drink_price[j])
Sub Total      = Cost of Meal + Cost of Drinks
Tax            = (Sub Total * Food_Tax_Rate) / 100
Grand Total    = Sub Total + Tax
```

> **Tax Rate Note (Section 12):** In the original VBA code, `Food_Tax = 0.35` followed by `/ 100` yields an effective rate of **0.35%** (`0.0035`). If a **35%** tax rate or standard GST rate (e.g., `5%` / `18%`) is desired, update `FOOD_TAX_PERCENT` in `db.php` (kept configurable in one constant). Totals are always recomputed server-side before saving so client tampering cannot alter persisted amounts.

---

## 6. Validation, Security & Reliability Architecture

| Concern | Mechanism | Addresses Problem Statement Item |
| --- | --- | --- |
| **Input Validation** | Client-side digit filtering mirrors VBA `IsNumeric` `AfterUpdate` checks; server-side casts quantities with `max(0, (int)...)`. | Section 4 & 7.1 (non-numeric entries cleared automatically) |
| **Authentication** | Session-protected routes (`require_auth()`); passwords hashed with `password_hash()` / verified with `password_verify()`. | Section 2.5, 10 & 12 (no plain-text password storage) |
| **SQL Injection Prevention** | All database reads/writes use parameterized PDO prepared statements (`?` placeholders). | Section 10 (database security) |
| **XSS Prevention** | All rendered user input (`customer_name`, `username`, dates) is escaped via `htmlspecialchars()`. | Output safety |
| **Bug Fixes Over VBA Draft** | Calculator `Cos()` and `Tan()` invoke `Math.cos()` / `Math.tan()` (not `Sin()`); `CDbl` and `lblDisplay` typos eliminated. | Section 12 (known VBA limitations) |
| **Data Durability** | Single local SQLite database file (`RMS/data/restaurant.db`) with atomic transactions; periodic file backup + UPS recommended. | Section 10 (power-loss protection) |

---

## 7. Runtime & Deployment Architecture

| Environment | Original Doc Target | Runnable Workspace Setup |
| --- | --- | --- |
| **Front End** | MS Access Forms + VBA | HTML5 / CSS3 / JS served by PHP 8.3 |
| **Back End / DB** | MS Access (`.accdb` / `.mdb`) | SQLite (`pdo_sqlite`) in `RMS/data/restaurant.db` + `sql/schema.sql` |
| **OS / Hardware** | Windows XP–10, Pentium III+, 256 MB RAM, 160 GB HDD | Windows 10/11, PHP 8.3 built-in server (`php -S 127.0.0.1:8000`) |

---

## 8. Implementation Roadmap

### Phase 1 — Core Billing & Fixes (Completed in `RMS/`)

- Welcome, Member Login, and Registration flows backed by `login` and `register` tables.
- Restaurant Billing POS with all 13 menu items, numeric validation, `COST OF ALL ITEMS`, `Save`, `New Sales`, `Previous Record`, `Next Record`, `Delete`, `Undo`, `Enable/Disable Ribbon`, and `Exit` confirmation.
- Built-in Calculator with fixed `Sin`/`Cos`/`Tan`/`Sqr`/`Mod`/`±`/`<X`/`C` behavior.
- Customer Details table view linked back to POS records.
- Secure password hashing and parameterized queries.

### Phase 2 — Future Enhancements (From Section 12)

1. **Dynamic Menu & Products CRUD:** Move hard-coded menu items into a `products` + `sale_items` schema with an Admin Menu Management page.
2. **Printable Receipts / PDF Export:** Generate printable thermal/A4 bills from `pos.php` and `customers.php`.
3. **Sales Analytics:** Daily, weekly, and monthly revenue and item-popularity reports.
4. **Role-Based Access Control (RBAC):** Separate permissions for `Admin`, `Manager`, and `Cashier`.
5. **Inventory & Multi-Channel Expansion:** Ingredient stock deduction, low-stock alerts, table reservations, and online ordering.
