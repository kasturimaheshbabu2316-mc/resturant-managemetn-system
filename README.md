# Restaurant Management System

A PHP + MySQL web application for browsing restaurants and menus, placing food orders, booking tables, and managing orders, reservations, restaurants, menus, and customers via an admin panel.

## Project Structure

- `RestaurantManagementSystem/RS/` — Main PHP web application
  - `index.php` — Customer home page and table booking form
  - `restaurants.php` & `dishes.php` — Restaurant listing, menu browsing, and shopping cart
  - `checkout.php` & `your_orders.php` — Order placement and order history
  - `your_reservation.php` — Customer table reservations and status tracking
  - `admin/` — Admin dashboard (`admin/index.php`, `admin/dashboard.php`, orders, reservations, restaurants, menus, users)
  - `connection/connect.php` — MySQL connection configuration
  - `SQL/online_rest.sql` — MySQL database schema and seed data
- `RestaurantManagementSystem/ER.png` — Entity-Relationship diagram

## Setup & Run

1. **Database (MySQL / MariaDB)**
   - Import `RestaurantManagementSystem/RS/SQL/online_rest.sql` into MySQL to create the `online_rest` database and tables (`admin`, `customer`, `res_category`, `restaurant`, `products`, `customer_orders`, `reservation`, `remark`).
   - Update database credentials in `RestaurantManagementSystem/RS/connection/connect.php` if your MySQL user/password differs from `root` / `""`.

2. **Web Server (PHP 8+ with `mysqli`)**
   - Using PHP's built-in server from `RestaurantManagementSystem/RS`:

     ```bash
     php -S localhost:8000
     ```

   - Or serve `RestaurantManagementSystem/RS` via XAMPP / WAMP / Laragon.

3. **Access**
   - Customer portal: `http://localhost:8000/index.php`
   - Admin portal: `http://localhost:8000/admin/index.php` (seeded admin login: `admin` / `admin123`)
