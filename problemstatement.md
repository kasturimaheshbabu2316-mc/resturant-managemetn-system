# Restaurant Management System: Problem Statement

## 1. Background

Restaurants run on speed and accuracy. Staff take orders, calculate bills, apply tax and keep track of what was sold, often all at the same time. In many small and mid-sized restaurants this is still done by hand or with a basic calculator. Manual billing is slow, error-prone and leaves no reliable record of sales.

## 2. Problem Statement

Restaurants that bill manually face these problems:

1. **Calculation errors.** Item totals, tax and the final bill are worked out by hand, so mistakes are common.
2. **Slow billing.** Customers wait while staff add up orders, especially at peak hours.
3. **No central record.** Sales details are scattered across paper slips, which makes daily or monthly review difficult.
4. **Hard-to-manage menu.** Adding, editing or removing items and prices means rewriting menus and updating staff by word of mouth.
5. **No access control.** Anyone can reach billing and sales data. There is no login or separation between admin and customer-facing functions.

**The need:** a simple, low-cost, easy-to-use desktop application that automates billing, stores sales data in one database, and restricts administrative functions to authorised users.

## 3. Proposed Solution

A **Restaurant Management System** built entirely in **Microsoft Access**. Access forms with VBA code provide the front end, and an Access database provides the back end. The system has two sections:

- **Administrator section:** secure login, registration, and product (menu) management.
- **User / Customer section:** item selection, automatic bill calculation, and a built-in calculator.

## 4. Aim and Objectives

**Aim:** to build a complete software solution that improves the efficiency of restaurant operations, with a focus on billing.

### Objectives

- Automate billing with item-wise cost, tax and total calculation.
- Store all registration, login and sales data in a relational database.
- Let the admin add, edit, delete and control menu items.
- Provide a login and register system so only authorised users can access the system.
- Validate input so that only numeric quantities are accepted.
- Keep the interface simple enough that new staff can use it with minimal training.
- Allow the menu to be extended with as many items as needed.

## 5. Scope

### In scope

- Admin login and registration
- Menu and product management (add, edit, delete, ID allocation)
- Order entry and bill generation for food and beverage items
- Tax and subtotal calculation
- Built-in calculator form
- Sales and registration data stored in MS Access tables
- Customer view form

### Out of scope (current version)

- Online ordering or web/mobile access
- Table reservations and kitchen order display
- Inventory and stock tracking
- Multi-branch or networked deployment
- Payment gateway integration

## 6. System Requirements

### Hardware

| Component | Requirement |
| --- | --- |
| Processor | Intel Pentium III or later |
| RAM | 256 MB |
| Cache | 512 KB |
| Hard disk | 160 GB |
| Monitor | 14" colour |
| Input | 108-key keyboard, optical mouse |

### Software

| Component | Requirement |
| --- | --- |
| Front end | MS Access Forms (VBA) |
| Back end | MS Access Database (.accdb / .mdb) |
| Operating system | Windows XP, 7, 8, 10 |

## 7. System Design

### 7.1 Input Design

Data enters through menus and dialog boxes to keep entry simple and reduce errors.

- **Administrator:** allot IDs to products, edit product details, delete product records, control the product list.
- **Customer:** enter item quantities on the billing form. Non-numeric entries are cleared automatically.
- **Main inputs:** admin login, registration, and item quantities.

### 7.2 Process Design

Billing flow:

```text
Login -> Restaurant form -> Enter item quantities -> Calculate cost
      -> Food subtotal + Drinks subtotal -> Add tax -> Final bill
```

Data Flow Diagrams and a System Flow Chart describe how data moves between the user, the forms and the database.

### 7.3 Database Design

The database is normalised to minimise redundancy and keep data consistent.

| Table | Purpose |
| --- | --- |
| **Admin login** | Stores admin credentials used to log in |
| **Register** | Stores registered user details |
| **Sales** | Stores billing and sales records |

Relationships between the tables are defined in the Access Relationships view.

### 7.4 Output Design

Output is the bill and the on-screen forms. Clear messages and confirmation dialogs (for example, "Confirm if you want to exit") guide the user, so even a first-time user can operate the system.

## 8. Key Modules and Features

| Module | What it does |
| --- | --- |
| **Welcome form** | Entry point of the application |
| **Admin login form** | Authenticates the admin and opens the main restaurant form |
| **Register form** | Creates a new user record |
| **Restaurant (billing) form** | Takes quantities for each item and calculates food total, drinks total, tax, subtotal and grand total |
| **Calculator form** | Digits 0-9, +, -, ×, ÷, mod, square, sin, cos, tan, backspace and clear |
| **Customer view form** | Customer-facing display of the order |
| **Ribbon controls** | Buttons to show or hide the Access ribbon so users cannot edit the design |
| **Exit confirmation** | Asks before closing a form |

### Menu items and prices used in the billing form

| Category | Item | Price |
| --- | --- | --- |
| Food | Fish | 50 |
| Food | Cheese burger | 50 |
| Food | Hamburger | 50 |
| Food | Fillet meal | 60 |
| Food | Burger meal | 45 |
| Food | Chicken burger | 70 |
| Food | Chicken leg | 70 |
| Food | Chinese (item) | 80 |
| Drinks | Tea | 10 |
| Drinks | Coffee | 10 |
| Drinks | Cola | 20 |
| Drinks | Orange | 30 |
| Drinks | Iced tea | 40 |

## 9. Feasibility Study

- **Economic feasibility:** low cost. It uses MS Access, which is already available on most office PCs, and needs no special hardware.
- **Technical feasibility:** runs on old and new Windows machines with modest specs. It is fast and easy to maintain.
- **Behavioural feasibility:** the interface is menu-driven and familiar. Login-based access gives proper authentication and protects sensitive data, which helps users accept the change from manual billing.

## 10. Implementation, Testing and Security

- **Testing:** each section was tested separately, then integrated. Acceptance testing was done with the user to confirm the requirements were met.
- **User training:** user manuals, demo and hands-on training, and a trial run before full switch-over.
- **Security:** access only through a valid username and password. The database is protected from unauthorised access, and a UPS is recommended to avoid data loss from power failure.
- **Maintenance:** bug fixes, minor enhancements and adjustments as the restaurant's needs change.

## 11. Expected Outcomes

- Faster and more accurate billing.
- A single, reliable record of registrations and sales.
- Easy menu updates by the admin.
- Controlled access through login.
- A system that small restaurants can adopt without extra cost or technical expertise.

## 12. Known Limitations and Future Enhancements

### Limitations found in the current implementation

- The tax formula divides by 100 after multiplying by `0.35`, so the effective tax is 0.35%, not 35%. Confirm the intended rate and correct it.
- The **COS** and **TAN** buttons call `Sin()`, so they return sine values. They should call `Cos()` and `Tan()`.
- Several procedures use `CDb1`, which should be `CDbl`, and `lblblDisplay` in the dot button looks like a typo for `lblDisplay`.
- Item prices are hard-coded in VBA, so changing a price means editing code instead of the Products table.
- Login and registration tables exist, but passwords should be stored securely, not as plain text.

### Future enhancements

- Read menu prices from a Products table so the admin can update them without touching code.
- Print or export the bill as a PDF.
- Daily and monthly sales reports.
- Inventory tracking and low-stock alerts.
- Role-based access (admin, cashier, manager).
- Web or mobile version with online ordering.

## 13. Conclusion

The Restaurant Management System replaces slow, error-prone manual billing with a simple, secure and low-cost desktop application. It covers the core billing workflow, from login to the final bill, and keeps all data in one relational database. The project also showed the importance of thorough requirement gathering and system analysis before coding begins.

## 14. References

### Books

- *Microsoft Office Access 2007: The Complete Reference*, McGraw-Hill Education (2007)
- *Microsoft Access 2007 Step by Step*, Microsoft Press (2007)
- *Visual Basic 6: The Complete Reference*, McGraw-Hill Education (1999)
- *ADO Programming in Visual Basic 6*, Prentice Hall PTR (1999)

### Websites

- <https://www.zoho.com>
- <https://books.google.co.in>
- <https://www.techwalla.com>
- <https://www.informationvine.com>
