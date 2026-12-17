# Restaurant Management System — Implementation Plan

This implementation plan breaks down the architecture defined in [architectureplan.md](architectureplan.md) into concrete engineering tasks, file deliverables, verification steps, and phased future work.

---

## 1. Implementation Strategy

- **Target Runtime:** PHP 8.3 + SQLite (`pdo_sqlite`) located in `doc/RestaurantManagementSystem/RMS/`, running locally via `php -S 127.0.0.1:8000` with zero external database setup.
- **Guiding Principles:**
  - Preserve every form, workflow, menu item, unit price, and billing rule specified in the system design.
  - Centralize pricing, tax calculation, DB initialization, and auth checks in `db.php` to avoid duplicated business logic.
  - Recompute all totals server-side before database persistence.
  - Resolve known draft defects (password hashing, `Cos`/`Tan` functions, `CDbl`/`lblDisplay` issues).

---

## 2. Phase 1 — Core System Implementation (`RMS/`)

### Milestone 1.1: Database Schema & Core Helpers

- **Deliverables:** `RMS/sql/schema.sql`, `RMS/db.php`
- **Tasks:**
  1. Define SQLite/SQL schema for `login`, `register`, and `sales` tables.
  2. Implement `get_db()` with `PDO::ERRMODE_EXCEPTION` and automatic schema creation (`initialize_schema()`) inside `RMS/data/restaurant.db`.
  3. Seed initial `login` admin user (`mahesh`) using `password_hash()`.
  4. Seed an initial sample row in `sales` (matching the ₹12,965.22 sample calculation) so navigation and reporting work on first launch.
  5. Implement `get_menu_catalog()` (8 food items + 5 drink items), `calculate_bill()`, `format_inr()`, and `require_auth()`.

### Milestone 1.2: Entry, Authentication & Registration

- **Deliverables:** `RMS/index.php`, `RMS/login.php`, `RMS/register.php`, `RMS/logout.php`
- **Tasks:**
  1. Build Welcome screen (`index.php`) displaying the welcome quote, title, and navigation to `login.php` / `register.php` (or `pos.php` when already signed in).
  2. Build Member Login (`login.php`) checking `login` and `register` tables via prepared statements and `password_verify()`, with `LOG IN`, `CANCEL`, and `REGISTER NEW` controls.
  3. Build Registration screen (`register.php`) with `FullName`, `UserName`, `EMAIL`, `PASSWORD`, `PHONE`, auto-filled `REG_DATE`, email/length validation, cross-table username uniqueness check, and `Sign In` link.
  4. Implement `logout.php` to clear `$_SESSION['rms_user']` and redirect to `index.php`.

### Milestone 1.3: Restaurant Billing POS & Record CRUD

- **Deliverables:** `RMS/pos.php`
- **Tasks:**
  1. Protect the route with `require_auth()`.
  2. Render `CUSTOMER NAME`, `CUSTOMER ID` (`(New)` or numeric ID), the 8 Meal inputs (`Fish` ₹50, `Cheese Burger` ₹50, `Ham Burger` ₹50, `Filet Meal` ₹60, `Burger Meal` ₹45, `Chicken Burger` ₹70, `Chicken Legend` ₹70, `Chicken Nuggets` ₹80), and the 5 Drink inputs (`Tea` ₹10, `Coffee` ₹10, `Orange` ₹30, `Cola` ₹20, `Ice Tea` ₹40).
  3. Add client-side digit-only input filtering to match `IsNumeric` validation.
  4. Implement `COST OF ALL ITEMS` live calculation (`Cost of Drinks`, `Cost of Meal`, `Sub Total`, `Tax` at `0.35%`, `Total`).
  5. Implement server-side `Save` (insert new or update existing record in `sales`) and `Delete` (with confirmation), plus `New Sales`, `Previous Record`, `Next Record`, `Undo`, `Enable Ribbon` / `Disable Ribbon`, and `Exit` confirmation.

### Milestone 1.4: Calculator, Customer Details & Styling

- **Deliverables:** `RMS/calculator.php`, `RMS/customers.php`, `RMS/assets/css/style.css`
- **Tasks:**
  1. Build `calculator.php` with `0-9`, `.`, `<X`, `C`, `±`, `+`, `-`, `*`, `/`, `Mod`, `Sqr`, `Sin` (`Math.sin`), `Cos` (`Math.cos`), `Tan` (`Math.tan`), `=`, and `Back` button returning to `pos.php`.
  2. Build `customers.php` listing all saved `sales` rows (`CUSTOMER ID`, `CUSTOMER NAME`, `COST OF DRINKS`, `COST OF MEAL`, `TAX`, `TOTAL`, `DATE`) with `Open` (loads `pos.php?id=...`) and `Close` actions.
  3. Apply consistent dark-wood and amber POS styling across all screens in `assets/css/style.css`, including responsive mobile layout breakpoints.

---

## 3. Verification & Acceptance Plan

| Check | Method | Expected Outcome |
| --- | --- | --- |
| **PHP Syntax** | Run `php -l` on all files in `RMS/` | 0 syntax errors |
| **Auth Guard** | Request `pos.php`, `calculator.php`, `customers.php` unauthenticated | Redirects to `login.php` |
| **Registration & Login** | Register new member, then sign in with seeded (`mahesh`) and new account | Succeeds and starts authenticated session |
| **Billing Math** | Submit `2 Fish` + `1 Burger Meal` + `3 Cola` | Meal = ₹145.00, Drinks = ₹60.00, SubTotal = ₹205.00, Tax = ₹0.72, Total = ₹205.72 |
| **CRUD & Navigation** | Save record, view in `customers.php`, navigate `Previous`/`Next`, delete record | DB updates cleanly and navigation reflects changes |
| **Calculator Functions** | Test arithmetic (`+`, `-`, `*`, `/`, `Mod`), `Sqr`, `Sin`, `Cos`, `Tan`, `<X`, `C`, `±` | Accurate numeric output with no JS errors |

---

## 4. Phase 2 — Future Enhancements Roadmap

| Priority | Feature | Planned Changes |
| --- | --- | --- |
| **P1** | **Dynamic Products Table** | Add `products` and `sale_items` tables (`architectureplan.md` §3.2); replace hard-coded catalog in `db.php` with DB queries and build an Admin Menu CRUD page (`add`, `edit`, `delete`, `toggle active`). |
| **P1** | **Configurable Tax Rate** | Expose `FOOD_TAX_PERCENT` as an admin-editable setting (supporting `0.35%`, `5%`, `18%`, or `35%`) stored in a `settings` table. |
| **P2** | **Printable Receipt / PDF** | Add a `receipt.php?id=...` view formatted for thermal/A4 `@media print` and browser PDF export linked from `pos.php` and `customers.php`. |
| **P2** | **Daily & Monthly Reports** | Add `reports.php` aggregating `sales` by day/month and top-selling food/drink items. |
| **P3** | **Role-Based Access Control** | Add `role` column (`admin`, `manager`, `cashier`) to `login`/`register` and restrict menu editing and record deletion to `admin`/`manager`. |
| **P3** | **Inventory & Online Ordering** | Track ingredient/item stock counts with low-stock alerts and optional table reservation / customer self-ordering portal. |
