<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: index.php
 * Description: Home / Book Catalog Page (Role-Based Edition).
 * Features:
 *   - Search & category filter via Prepared Statements (Ch7)
 *   - Responsive card layout displaying Title, Author, Price, Category, Quantity
 *   - JavaScript live total price calculation of selected books
 *   - "Proceed to Checkout" action to place customer orders
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

$page_title = "Book Catalog";
$active_page = "home";

// Flash notifications from authorization checks
$flash_msg = "";
$flash_type = "info";

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'forbidden') {
        $flash_msg = "⛔ Access Denied: That page requires Manager administrative privileges.";
        $flash_type = "danger";
    } elseif ($_GET['msg'] === 'welcome') {
        $flash_msg = "🎉 Welcome to your new account! Start exploring textbooks below.";
        $flash_type = "success";
    }
}

// --------------------------------------------------------------------
// 1. Read Search & Category Filter
// --------------------------------------------------------------------
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$category = isset($_GET['category']) ? trim($_GET['category']) : "";

$categories_list = [
    "Computer Science",
    "Engineering",
    "Mathematics",
    "Science",
    "Literature"
];

// --------------------------------------------------------------------
// 2. Query Books from MySQL via Prepared Statements (Ch7 Security)
// --------------------------------------------------------------------
$books = [];
$total_catalog_count = 0;

if ($conn) {
    $sql = "SELECT id, title, author, category, price, quantity FROM books WHERE 1=1";
    $params = [];
    $types = "";

    if ($search !== "") {
        $sql .= " AND (title LIKE ? OR author LIKE ?)";
        $search_param = "%" . $search . "%";
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= "ss";
    }

    if ($category !== "" && $category !== "all") {
        $sql .= " AND category = ?";
        $params[] = $category;
        $types .= "s";
    }

    $sql .= " ORDER BY id DESC";

    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $books[] = $row;
        }
        mysqli_stmt_close($stmt);
    }

    $cnt_res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM books");
    if ($cnt_res) {
        $cnt_row = mysqli_fetch_assoc($cnt_res);
        $total_catalog_count = (int)$cnt_row['cnt'];
    }
}

include "includes/header.php";
?>

<!-- Status Notifications (e.g. Access Denied feedback) -->
<?php if ($flash_msg): ?>
    <div class="alert alert-<?php echo $flash_type; ?>">
        <div><?php echo htmlspecialchars($flash_msg); ?></div>
    </div>
<?php endif; ?>

<!-- ================================================================
     1. Welcome Hero Section (Project 2 Requirement)
     ================================================================ -->
<section class="hero-section">
    <h1>Welcome to the Online Bookstore</h1>
    <p>
        Browse textbook listings, filter by engineering/computing fields, calculate live selected costs, 
        and place customer orders. Includes dual roles for Store Managers and Customers.
    </p>
    <div class="hero-stats">
        <div class="stat-item">
            Available Titles: <strong><?php echo $total_catalog_count; ?></strong>
        </div>
        <div class="stat-item">
            Current User: <strong><?php echo is_logged_in() ? htmlspecialchars(current_user()['name']) . ' (' . ucfirst(current_user()['role']) . ')' : 'Guest (Not Logged In)'; ?></strong>
        </div>
        <div class="stat-item">
            Course: <strong>315 COMP – Web Programming (2026–2027)</strong>
        </div>
    </div>
</section>

<!-- Database Connection Notice (if offline) -->
<?php if ($db_error): ?>
    <div class="alert alert-danger">
        <div>
            <div class="alert-title">⚠️ Database Offline or Not Configured</div>
            <p>Could not connect to MySQL: <em><?php echo htmlspecialchars($db_error); ?></em></p>
            <p style="margin-top: 0.4rem; font-size: 0.85rem;">
                <strong>Setup note:</strong> Please ensure MySQL is running in XAMPP and import <code>database/schema_v2.sql</code> into phpMyAdmin.
            </p>
        </div>
    </div>
<?php endif; ?>

<!-- ================================================================
     2. Search Bar & Category Filter (Project 2 Requirement)
     ================================================================ -->
<div class="filter-card">
    <form method="GET" action="index.php" class="filter-form">
        <div class="search-group">
            <label for="search" class="input-label">🔍 Search Titles & Authors</label>
            <input 
                type="text" 
                id="search" 
                name="search" 
                class="form-control" 
                placeholder="Search by book title or author..." 
                value="<?php echo htmlspecialchars($search); ?>"
            >
        </div>

        <div class="category-group">
            <label for="category" class="input-label">📂 Category Filter</label>
            <select id="category" name="category" class="form-select">
                <option value="all">All Categories</option>
                <?php foreach ($categories_list as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="align-self: flex-end; display: flex; gap: 0.5rem;">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($search !== "" || ($category !== "" && $category !== "all")): ?>
                <a href="index.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- ================================================================
     3. Catalog Header Bar
     ================================================================ -->
<div class="catalog-header-bar">
    <h2>
        Available Books Catalog
        <span style="font-size: 0.92rem; font-weight: normal; color: var(--text-muted);">
            (<?php echo count($books); ?> <?php echo count($books) === 1 ? 'book' : 'books'; ?> found)
        </span>
    </h2>
    <div style="font-size: 0.85rem; color: var(--text-muted);">
        Check items below to calculate the live total price and checkout
    </div>
</div>

<!-- ================================================================
     4. Responsive Book Card Grid (Project 2 Requirement)
     ================================================================ -->
<?php if (empty($books)): ?>
    <div class="empty-state">
        <h3>No books found</h3>
        <p>No books matched your criteria. Try adjusting search filters.</p>
        <div style="margin-top: 1rem;">
            <a href="index.php" class="btn btn-secondary btn-sm">Clear Filter</a>
            <?php if (is_manager()): ?>
                <a href="add_book.php" class="btn btn-primary btn-sm">Add New Book</a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <!-- Form wrapping the catalog to submit selected books to checkout.php -->
    <form method="GET" action="checkout.php" id="selected-checkout-form">
        <!-- Container for dynamically injected hidden inputs -->
        <div id="selected-books-hidden-inputs"></div>

        <div class="book-grid">
            <?php foreach ($books as $book): ?>
                <?php 
                    $cat_slug = strtolower(str_replace(' ', '-', $book['category']));
                    $is_in_stock = ($book['quantity'] > 0);
                ?>
                <article class="book-card">
                    <div>
                        <div class="card-top">
                            <span class="category-badge <?php echo htmlspecialchars($cat_slug); ?>">
                                <?php echo htmlspecialchars($book['category']); ?>
                            </span>

                            <!-- Checkbox for JavaScript Live Price Calculation (Project 2 Requirement) -->
                            <label class="card-select-label" title="<?php echo $is_in_stock ? 'Select to calculate total & purchase' : 'Out of stock'; ?>">
                                <input 
                                    type="checkbox" 
                                    class="card-select-checkbox" 
                                    data-price="<?php echo htmlspecialchars($book['price']); ?>"
                                    data-book-id="<?php echo (int)$book['id']; ?>"
                                    <?php echo !$is_in_stock ? 'disabled' : ''; ?>
                                    aria-label="Select <?php echo htmlspecialchars($book['title']); ?>"
                                >
                                <span><?php echo $is_in_stock ? 'Select' : 'Sold Out'; ?></span>
                            </label>
                        </div>

                        <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>

                        <p class="book-author">
                            <span>✍️ <?php echo htmlspecialchars($book['author']); ?></span>
                        </p>
                    </div>

                    <div class="book-meta">
                        <div>
                            <!-- Styled Price (Project 2 Requirement) -->
                            <div class="book-price">$<?php echo number_format((float)$book['price'], 2); ?></div>
                            
                            <!-- Quantity / Stock Indicator (Project 2 Requirement) -->
                            <span class="stock-indicator <?php echo $is_in_stock ? 'stock-in' : 'stock-out'; ?>">
                                <?php if ($is_in_stock): ?>
                                    ● In Stock (<?php echo (int)$book['quantity']; ?> available)
                                <?php else: ?>
                                    ✕ Out of Stock
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- ============================================================
             5. Selected Books Total Price & Purchase Bar (Project 2 Requirement)
             Calculated live via vanilla JavaScript (assets/js/main.js)
             ============================================================ -->
        <div class="total-calculator-bar" id="total-calculator-bar">
            <div class="total-calc-info">
                <div>
                    Selected Books: <strong id="selected-total-count">0</strong>
                </div>
                <div>
                    Calculated Total: <span class="total-calc-amount" id="selected-total-amount">$0.00</span>
                </div>
            </div>

            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <button type="button" class="btn btn-secondary btn-sm" id="clear-selection-btn">
                    Clear Selection
                </button>
                <button type="button" class="btn btn-secondary btn-sm" id="select-all-btn">
                    Select All In-Stock
                </button>
                <button 
                    type="submit" 
                    class="btn btn-success" 
                    id="checkout-btn" 
                    style="opacity: 0.5; pointer-events: none;"
                    title="Proceed to checkout with selected books"
                >
                    🛒 Proceed to Checkout
                </button>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php
if ($conn) {
    close_db_connection($conn);
}
include "includes/footer.php";
?>
