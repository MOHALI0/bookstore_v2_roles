# Online Bookstore – Updated Role-Based Access Edition (v2)
**Course:** 315 COMP – Web Programming  
**Institution:** Jazan University, College of Engineering & Computer Science  
**Academic Year:** 2026–2027  
**Project:** Project 2 – Online Bookstore (Role Access & Orders Update)  

---

## 1. Overview & New Features

This folder (`bookstore_v2_roles/`) contains the **updated version** of Project 2. It introduces **Role-Based Access Control (RBAC)** supporting two roles:
1. **Manager (`manager`)**: Has complete administrative control to manage books (add, edit, delete), view all registered customer accounts, and inspect all customer sales orders and order items.
2. **User / Customer (`user`)**: Can browse the catalog, use the live JavaScript price calculator, purchase books, proceed through checkout, and view their personal order history.

### Security Highlights (Aligned with Course Slides):
- **Sessions & Auth (Ch6 Slide 24-27):** Secure sessions with `session_start()`, session regeneration upon login (`session_regenerate_id(true)`) to prevent session fixation, and complete session destruction on logout (`session_unset(); session_destroy()`).
- **Password Hashing (Ch7 Slide 13-14):** Passwords hashed using bcrypt via `password_hash($pass, PASSWORD_BCRYPT)` and verified using `password_verify($pass, $hash)`.
- **Server-Side Role Protection:** Enforced at the controller level using `require_manager()` and `require_login()` in `includes/auth.php`—never relying purely on hidden navigation links.
- **SQL Injection Prevention (Ch7 Slide 5):** 100% of queries use MySQLi prepared statements (`mysqli_prepare`, `mysqli_stmt_bind_param`, `mysqli_stmt_execute`).
- **Cross-Site Scripting (XSS) Prevention (Ch7 Slide 8):** Dynamic user data is escaped using `htmlspecialchars()`.
- **Database Transactions:** The checkout and order placement process uses an ACID-compliant MySQL transaction (`mysqli_begin_transaction`, `mysqli_commit`, `mysqli_rollback`) to guarantee that book stock is never oversold.

---

## 2. Folder & File Structure

```text
bookstore_v2_roles/
├── assets/
│   ├── css/
│   │   └── style.css            # Responsive styles (cards, grid, tables, auth cards, badges)
│   └── js/
│       └── main.js              # Live price calculation, checkout sync & delete confirmation
├── config/
│   └── db.php                   # Database connection setup (Localhost & InfinityFree ready)
├── database/
│   └── schema_v2.sql            # Database schema with users, books, orders, order_items & demo accounts
├── includes/
│   ├── auth.php                 # Role-Based Access Control helpers (require_login, require_manager)
│   ├── header.php               # Dynamic role-aware navigation bar
│   └── footer.php               # Shared footer template
├── add_book.php                 # [Manager-only] Add book form and validation
├── checkout.php                 # [Customer-only] Order review, quantity adjustment & transaction placement
├── delete_book.php              # [Manager-only] Delete book controller action
├── edit_book.php                # [Manager-only] Edit book details and stock
├── index.php                    # Home / Catalog with search, filter, live total & checkout button
├── login.php                    # Login page with demo credentials quick-fill buttons
├── logout.php                   # Session cleanup and logout script
├── manage_books.php             # [Manager-only] Inventory table with quantities, Edit & Delete actions
├── manage_orders.php            # [Manager-only] All customer orders & revenue report
├── manage_users.php             # [Manager-only] Table listing all registered customer & manager accounts
├── my_orders.php                # [Customer-only] Customer personal order history
├── order_success.php            # [Customer-only] Order invoice & confirmation receipt
├── register.php                 # Customer self-registration page with bcrypt hashing
└── README.md                    # This documentation file
```

---

## 3. Default Accounts

The database schema (`database/schema_v2.sql`) comes pre-seeded with the required default accounts:

| Role | Username / Name | Email Address | Password | Permissions & Access |
|---|---|---|---|---|
| **Manager** | `manager` | `manager@bookstore.com` | `password123` | Full administrative access: View Users, Manage Books (Add/Edit/Delete), View All Customer Orders |
| **First User** | `user1` | `user1@bookstore.com` | `password123` | Customer access: Browse Catalog, Select Books, Live Price Calculator, Checkout/Place Orders, My Orders |
| **Second User** | `user2` | `user2@bookstore.com` | `password123` | Customer access: Browse Catalog, Select Books, Live Price Calculator, Checkout/Place Orders, My Orders |

*(Password for all default accounts is hashed using `password_hash('password123', PASSWORD_BCRYPT)` in `database/schema_v2.sql`).*

---

## 4. How to Run Locally

### Prerequisites:
- PHP 8.x or 7.4+ installed.
- MySQL server (e.g., via **XAMPP**, **WampServer**, or native MySQL).

### Steps:
1. **Start MySQL:**
   - Open your XAMPP Control Panel and start MySQL (and Apache if using Apache).
2. **Import Database Schema:**
   - Open phpMyAdmin (`http://localhost/phpmyadmin`).
   - Click the **Import** tab.
   - Choose `bookstore_v2_roles/database/schema_v2.sql`.
   - Click **Import** (or **Go**).
   - This creates `bookstore_roles_db` and all four tables with pre-seeded books, demo accounts, and sample orders.
3. **Start the PHP Built-in Server:**
   - Open your terminal inside `bookstore_v2_roles/`:
     ```bash
     cd bookstore_v2_roles
     php -S 0.0.0.0:8002
     ```
4. **Open in Browser:**
   - Visit: `http://localhost:8002`

---

## 5. How to Deploy to InfinityFree (Free Live Hosting)

1. Create a free account at [InfinityFree.com](https://www.infinityfree.com).
2. In vPanel, open **MySQL Databases** and create a database (e.g. `epiz_xxxx_bookstore2`).
3. Click **phpMyAdmin** next to the database, open the **Import** tab, upload `database/schema_v2.sql`, and click **Go**.
4. Open `config/db.php` and uncomment/fill your InfinityFree MySQL credentials:
   ```php
   $db_host = "sqlxxx.epizy.com";           // Your InfinityFree MySQL Hostname
   $db_user = "epiz_xxxxxxxx";              // Your InfinityFree MySQL Username
   $db_pass = "YourAccountPassword";        // Your vPanel Password
   $db_name = "epiz_xxxxxxxx_bookstore2";   // Your InfinityFree Database Name
   $db_port = 3306;
   ```
5. In the vPanel **Online File Manager**, open the **`htdocs/`** directory.
6. Upload all files from `bookstore_v2_roles/` directly into `htdocs/`.
7. Access your free live domain (e.g. `http://yourname.epizy.com`).

---

## 6. Where to Safely Edit Values Later

- **Currency Symbol:**
  - Edit `assets/js/main.js`: line 14 (`const CURRENCY_SYMBOL = "$";`).
  - Search for `$` in PHP files to adapt to `SAR`, `€`, `£`, etc.
- **Book Categories:**
  - Edit `$categories_list` at the top of `index.php`, `add_book.php`, and `edit_book.php`.
- **Role Permissions & Rules:**
  - In `includes/auth.php`: adjust `is_manager()`, `require_manager()`, or add new permission helpers.
- **Styling & Theme Colors:**
  - In `assets/css/style.css`: adjust `:root` color variables (e.g. `--primary`, `--manager-color`, `--accent`).
