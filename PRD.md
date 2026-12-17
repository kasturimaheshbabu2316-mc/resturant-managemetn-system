# Restaurant Management System — Product Requirements Document (PRD)

## 1. Product Overview

The **Restaurant Management System (RMS)** is a billing and sales management application built for small and mid-sized restaurants to replace slow, error-prone manual billing. It automates item-wise cost, drink/meal subtotals, tax, and grand total calculations while storing login, registration, and sales records in a central relational database.

This PRD synthesizes the requirements from [problemstatement.md](problemstatement.md), [architectureplan.md](architectureplan.md), [implementationplan.md](implementationplan.md), and [edgecase.md](edgecase.md).

---

## 2. Goals & Objectives

- **Eliminate calculation mistakes:** Automatically compute meal cost, drink cost, subtotal, tax, and final bill totals.
- **Speed up checkout:** Allow staff to enter item quantities rapidly and calculate or save bills in one click.
- **Centralize sales records:** Persist every customer bill with timestamped totals in a relational database for review.
- **Enforce access control:** Restrict billing, calculator, and sales history screens behind authenticated user login.
- **Keep UX simple:** Provide a menu-driven interface with numeric input validation so new staff require minimal training.

---

## 3. Target Users & Personas

| Persona | Primary Needs | Key Modules Used |
| --- | --- | --- |
| **Restaurant Admin / Owner** | Control access, register staff/members, review sales history, and manage menu/pricing (Phase 2). | Login, Registration, Customer Details, Ribbon Controls |
| **Cashier / Billing Operator** | Enter customer name and item quantities quickly, calculate totals, perform quick math, and save/edit/delete bills. | Restaurant Billing POS, Built-in Calculator |
| **Customer (View Mode)** | View accurate itemized totals (`COST OF DRINKS`, `COST OF MEAL`, `TAX`, `TOTAL`) on screen. | Customer Details View |

---

## 4. Functional Requirements

### FR-1: Welcome & Entry Screen (`index.php`)

- Display the welcome banner (`"FOOD IS LIKE A LANGUAGE, IT COMMUNICATES SO MUCH."` and `"WELCOME"`).
- Provide direct navigation to **Member Login** and **Register New** (or **Open Billing System** / **Logout** when a session is active).

### FR-2: Member Login & Session Guard (`login.php`, `logout.php`)

- Authenticate users against both the `login` table (seeded admin account: `mahesh`) and the `register` table.
- Reject empty or invalid credentials with a clear inline error message.
- Redirect unauthenticated access attempts on protected routes (`pos.php`, `calculator.php`, `customers.php`) to `login.php`.
- Support **CANCEL** (return to Welcome) and **REGISTER NEW** (open Registration).

### FR-3: User Registration (`register.php`)

- Capture `FullName`, `UserName`, `EMAIL`, `PASSWORD`, `PHONE`, and auto-populated read-only `REG_DATE`.
- Validate that all fields are non-empty, `EMAIL` is valid, `PASSWORD` meets minimum length, and `UserName` is unique across `login` and `register`.
- Hash passwords securely using `password_hash()` before storing in `register`.
- Provide **Cancel** and **Sign In** links.

### FR-4: Restaurant Billing POS & Calculation Engine (`pos.php`, `db.php`)

- Capture `CUSTOMER NAME` and display `CUSTOMER ID` (`(New)` for unsaved bills or numeric ID for saved records).
- Support quantity entry for all **13 menu items**:
  - **Food (8 items):** Fish (`₹50`), Cheese Burger (`₹50`), Ham Burger (`₹50`), Filet Meal (`₹60`), Burger Meal (`₹45`), Chicken Burger (`₹70`), Chicken Legend (`₹70`), Chicken Nuggets (`₹80`).
  - **Drinks (5 items):** Tea (`₹10`), Coffee (`₹10`), Cola (`₹20`), Orange (`₹30`), Ice Tea (`₹40`).
- Validate item inputs so non-numeric characters are rejected/stripped automatically.
- Compute and display on **COST OF ALL ITEMS** (and recompute server-side on **Save**):
  - `COST OF MEAL` = sum of food quantities × unit prices
  - `COST OF DRINKS` = sum of drink quantities × unit prices
  - `SUB TOTAL` = `COST OF MEAL + COST OF DRINKS`
  - `TAX` = `(SUB TOTAL * 0.35) / 100` (`0.35%`)
  - `TOTAL` = `SUB TOTAL + TAX`

### FR-5: Sales Record Persistence & Navigation (`pos.php`)

- **Save:** Validate `CUSTOMER NAME` is present, recompute totals server-side, and insert or update the record in `sales`.
- **New Sales:** Reset form to a blank `(New)` order.
- **Previous Record / Next Record:** Step sequentially through saved `sales` rows; disable buttons when at boundaries or when no records exist.
- **Delete:** Prompt for confirmation before deleting the active saved record from `sales`.
- **Undo:** Restore `CUSTOMER NAME`, item quantities, and totals to the initial loaded state.

### FR-6: Ribbon Controls & Exit Confirmation (`pos.php`)

- Provide **Enable Ribbon** and **Disable Ribbon** buttons to show or hide the top navigation bar.
- Prompt for confirmation (`"Confirm if you want to exit?"`) on **Exit** before logging out.

### FR-7: Built-in Calculator (`calculator.php`)

- Provide digits `0–9`, decimal `.` (single-decimal guard), backspace `<X`, clear `C`, sign toggle `±`, binary operators (`+`, `-`, `*`, `/`, `Mod`), unary functions (`Sqr`, `Sin`, `Cos`, `Tan`), equals `=`, and **Back** navigation to `pos.php`.
- Handle division/modulo by zero safely without crashing.

### FR-8: Customer Details Sales Log (`customers.php`)

- Display saved bills in reverse chronological order (`CUSTOMER ID`, `CUSTOMER NAME`, `COST OF DRINKS`, `COST OF MEAL`, `TAX`, `TOTAL`, `DATE`).
- Provide **Open** (loads the selected bill into `pos.php?id=...`), **New Sale**, and **Close** (returns to `pos.php`).

---

## 5. Non-Functional Requirements

| Category | Requirement |
| --- | --- |
| **Security** | Passwords must be hashed (`password_hash()` / `password_verify()`), SQL queries must use PDO prepared statements, and rendered user text must be HTML-escaped (`htmlspecialchars()`). |
| **Data Integrity** | Server-side `calculate_bill()` must always recompute totals regardless of client state; non-numeric or negative quantities must clamp to `0`. |
| **Reliability** | Local SQLite database (`RMS/data/restaurant.db`) auto-initializes if absent; regular file backups and UPS protection are recommended. |
| **Usability & Compatibility** | Responsive layout usable on Windows desktops (`1024px+`) and smaller viewports; runs on modest hardware with PHP 8.3 (`pdo_sqlite`). |

---

## 6. Scope Boundaries & Phase 2 Roadmap

### In Scope (Current Release — `RMS/`)

- Welcome, Login, and Registration workflows
- 13-item Food & Drink Billing POS with tax calculation and CRUD navigation
- Built-in Scientific Calculator
- Customer Details sales log

### Out of Scope in Current Release (Planned for Phase 2)

- Dynamic `products` & `sale_items` CRUD without code changes
- Configurable tax rate setting (e.g., `0.35%`, `5%`, `18%`, or `35%`)
- Printable / PDF invoice export
- Daily and monthly revenue reports
- Role-based access control (`Admin`, `Manager`, `Cashier`)
- Inventory/low-stock alerts, table reservations, and online ordering
