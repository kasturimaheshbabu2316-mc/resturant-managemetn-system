# Restaurant Management System — Edge Cases & Failure Modes

This document catalogues edge cases, boundary conditions, failure modes, and mitigations mapped directly to the milestones in [implementationplan.md](implementationplan.md) and the codebase in `doc/RestaurantManagementSystem/RMS/`.

---

## 1. Database & Initialization (`Milestone 1.1` — `db.php`, `sql/schema.sql`)

| Edge Case | Impact / Behavior | Current Handling | Recommended Mitigation |
| --- | --- | --- | --- |
| **Missing `data/` folder or `.db` file on first run** | First request could fail if storage is absent. | `get_db()` creates `RMS/data/` recursively and initializes `login`, `register`, and `sales`. | Ensure the web server process has write permissions to `RMS/data/`. |
| **PHP `pdo_sqlite` extension disabled** | App fails with `PDOException: could not find driver`. | Requires `extension=pdo_sqlite` and `extension=sqlite3` in `php.ini`. | Keep startup check or setup docs verifying `php -m` includes `pdo_sqlite`. |
| **Concurrent first-boot seeding race** | Two simultaneous first requests could both see `COUNT(*) = 0` and hit a `UNIQUE` constraint error. | Seed runs inside `initialize_schema()`. | Use `INSERT OR IGNORE INTO login ...` and wrap seeding in a transaction. |
| **Concurrent SQLite write lock (`SQLITE_BUSY`)** | Simultaneous `Save` or `Register` requests can briefly contend for the file lock. | Default PDO timeout applies. | Set `PDO::ATTR_TIMEOUT` / `PRAGMA busy_timeout = 5000;` in `get_db()`. |

---

## 2. Entry, Authentication & Registration (`Milestone 1.2` — `index.php`, `login.php`, `register.php`, `logout.php`)

| Edge Case | Impact / Behavior | Current Handling | Recommended Mitigation |
| --- | --- | --- | --- |
| **Unauthenticated direct URL or POST access** | User tries to open or submit `pos.php`, `calculator.php`, or `customers.php` without logging in. | `require_auth()` runs at the top of each protected page (before POST handling) and redirects to `login.php`. | Keep `require_auth()` before any request mutation and add CSRF tokens for multi-user deployments. |
| **Whitespace-only username or empty fields** | Blank credentials or empty registration fields submitted. | `trim()` + empty checks reject blank submissions with an inline error banner. | Also trim/validate password isn't purely whitespace on registration. |
| **Case sensitivity on usernames (`Mahesh` vs `mahesh`)** | SQLite `TEXT UNIQUE` is case-sensitive, allowing visually confusing duplicate accounts. | Exact match on `username`. | Store/query usernames with `COLLATE NOCASE` or normalize to lowercase. |
| **Cross-table username collision** | A new registrant picks a seeded admin username (`mahesh`). | `register.php` checks both `login` and `register` tables before inserting. | Keep unified check or consolidate auth into a single `users` table with a `role` column in Phase 2. |
| **Invalid email or malformed phone number** | Bad contact details entered during registration. | `filter_var($email, FILTER_VALIDATE_EMAIL)` rejects invalid emails; `phone` checks non-empty only. | Add regex/length validation (e.g., 10–15 digits) for `phone`. |
| **Password shorter than minimum** | Weak password submitted on registration. | Enforces `strlen($password) >= 4` and hashes via `password_hash()`. | Raise minimum length to 8 characters when moving beyond demo/college scope. |

---

## 3. Restaurant Billing POS & Record CRUD (`Milestone 1.3` — `pos.php`)

| Edge Case | Impact / Behavior | Current Handling | Recommended Mitigation |
| --- | --- | --- | --- |
| **Negative, decimal, or alphabetic quantities (`-3`, `1.5`, `abc`)** | Invalid quantities could corrupt totals or produce negative bills. | JS strips non-digits on `input`; server casts `max(0, (int)($quantities[$key] ?? 0))`. | Add a realistic upper cap (e.g., `min(..., 9999)`) to prevent extreme integer overflow. |
| **Saving without `CUSTOMER NAME`** | Creates an anonymous/unidentifiable bill. | Server rejects save with `"Please enter Customer Name before saving."` while preserving entered quantities in the form. | Keep server validation + add HTML `required` hint on `customer_name` when saving. |
| **Saving an all-zero order (`₹ 0.00`)** | Staff clicks `Save` before entering any item quantities. | Allowed; saves a `₹ 0.00` record. | Optionally require `sub_total > 0` before saving a bill. |
| **Floating-point rounding mismatch (JS vs PHP)** | At half-paise boundaries (e.g., `₹10.00 * 0.35% = 0.035`), JS binary float may round to `0.03` while PHP `round(..., 2)` returns `0.04`. | Server-side `calculate_bill()` is authoritative on `Save`; client display is preview-only. | Use integer paise arithmetic (`Math.round(subTotalPaise * 35 / 10000)`) in both JS and PHP for exact parity. |
| **Stale record `Save` or `Delete` across two tabs** | Tab A deletes `customer_id = 5`, then Tab B clicks `Save` or `Delete` for `id = 5`. | `UPDATE`/`DELETE` matches 0 rows silently and redirects as if succeeded. | Check `$stmt->rowCount() === 0` and show a `"Record no longer exists"` warning. |
| **Empty `sales` table after deleting all records** | Navigation (`Previous Record` / `Next Record`) has no rows to load. | Buttons render disabled; `CUSTOMER ID` displays `(New)` without errors. | Verified safe; no further change needed. |
| **`Undo` on saved vs new unsaved order** | User edits quantities and wants to revert. | Restores the page-load snapshot of `customer_name` and all 13 quantities and recalculates totals. | Verified safe; note `Undo` only reverts unsaved edits in the current form session. |
| **`Disable Ribbon` across page reloads** | Operator hides the top ribbon, then navigates or refreshes. | Ribbon state is client-side DOM only and reappears on navigation. | Store ribbon preference in `sessionStorage` / `localStorage` if persistence across pages is desired. |

---

## 4. Calculator (`Milestone 1.4` — `calculator.php`)

| Edge Case | Impact / Behavior | Current Handling | Recommended Mitigation |
| --- | --- | --- | --- |
| **Division or Modulo by zero (`/` or `Mod` `0`)** | Could display `Infinity`, `NaN`, or error. | Returns `0` safely when `secondNum === 0`. | Optionally display `"Cannot divide by 0"` and reset state cleanly. |
| **Multiple decimal points (`12.3.4`)** | Produces invalid numeric strings. | Blocked via `!display.textContent.includes('.')`. | Verified safe. |
| **Backspace (`<X`) down to a lone minus sign (`"-"`)** | Negating `"5"` to `"-5"` then pressing `<X` leaves `"-"` on screen. | `parseFloat("-") || 0` avoids `NaN` in math, though `"-"` displays briefly. | Reset display to `"0"` when `slice(0, -1)` yields `""` or `"-"`. |
| **Radians vs Degrees in `Sin` / `Cos` / `Tan`** | Entering `90` + `Sin` gives `0.8939966636` (radians) rather than `1` (degrees). | Uses standard JS `Math.sin()`, `Math.cos()`, `Math.tan()` (radians). | Label mode (`RAD`) or add a `DEG/RAD` toggle if degree input is expected by cashiers. |
| **Pressing `=` with no pending operator** | Clicking `=` immediately after entering a number. | Safely exits early (`if (firstNum === null || operator === null) return;`). | Verified safe. |
| **Large exponentiation (`Sqr` repeated)** | Repeated `Sqr` can reach `Infinity`. | Displays `"Infinity"` without crashing. | Guard `!Number.isFinite(res)` to show `"Overflow"` and reset on next key. |

---

## 5. Customer Details View (`Milestone 1.4` — `customers.php`)

| Edge Case | Impact / Behavior | Current Handling | Recommended Mitigation |
| --- | --- | --- | --- |
| **No sales records present** | Empty table body on fresh/cleared DB. | Renders `"No sales records found."` spanning all 8 columns. | Verified safe. |
| **XSS via `customer_name`** | Special characters or `<script>` tags entered as customer name. | Escaped everywhere via `htmlspecialchars()`. | Keep consistent escaping in all future receipt/report templates. |
| **Large table size (1,000+ sales)** | Loading all rows in one query slows rendering over time. | `ORDER BY customer_id DESC` fetches all rows. | Add `LIMIT` / `OFFSET` pagination and date/name search filter in Phase 2. |

---

## 6. Phase 2 Migration Edge Cases (`implementationplan.md` §4)

1. **Historical Price Integrity:** When migrating to a dynamic `products` table, store `unit_price` and `line_total` in `sale_items` at checkout time so future menu price edits never alter past invoices.
2. **Soft Deletes for Menu Items:** Never hard-delete a product referenced by historical `sale_items`; mark `is_active = 0` to keep past sales reports intact.
3. **Tax Rate Changes Over Time:** Persist `tax_rate` alongside `tax` on each `sales` row whenever `FOOD_TAX_PERCENT` becomes admin-configurable, ensuring historical audits remain accurate.
4. **Power Loss / Backup:** Because SQLite stores all tables in `RMS/data/restaurant.db`, schedule periodic file copies of `restaurant.db` (or use SQLite `.backup`) alongside a UPS as recommended in [problemstatement.md](problemstatement.md).
