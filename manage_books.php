<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: manage_books.php
 * Description: Manager-Only Inventory Management Table.
 * Features:
 *   - Enforces Manager role (require_manager())
 *   - Lists all books with quantities
 *   - Edit and Delete actions with JavaScript confirmation
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

// Enforce Manager Role strictly on server side
require_manager();

$page_title = "Manage Books Inventory";
$active_page = "manage_books";

$flash_message = "";
$flash_type = "success";

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'deleted') {
        $flash_message = "Book was successfully deleted from inventory.";
    } elseif ($_GET['msg'] === 'updated') {
        $flash_message = "Book information was successfully updated.";
    } elseif ($_GET['msg'] === 'added') {
        $flash_message = "New book was successfully added to inventory.";
    } elseif ($_GET['msg'] === 'not_found') {
        $flash_message = "The requested book could not be found.";
        $flash_type = "danger";
    }
}

// Fetch all books
$books = [];
if ($conn) {
    $result = mysqli_query($conn, "SELECT id, title, author, category, price, quantity FROM books ORDER BY id DESC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $books[] = $row;
        }
    }
}

include "includes/header.php";
?>

<div class="catalog-header-bar">
    <div>
        <h2>⚙️ Manage Books Inventory</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.2rem;">
            Manager administrative dashboard to track quantities, edit titles, and remove records.
        </p>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <a href="manage_orders.php" class="btn btn-secondary btn-sm">
            📋 View Customer Orders
        </a>
        <a href="add_book.php" class="btn btn-primary btn-sm">
            ➕ Add New Book
        </a>
    </div>
</div>

<!-- Flash Notifications -->
<?php if ($flash_message): ?>
    <div class="alert alert-<?php echo $flash_type; ?>">
        <div><?php echo htmlspecialchars($flash_message); ?></div>
    </div>
<?php endif; ?>

<!-- Books Table -->
<div class="table-card">
    <?php if (empty($books)): ?>
        <div class="empty-state">
            <h3>No books in inventory</h3>
            <p>Your bookstore database has no records yet.</p>
            <div style="margin-top: 1rem;">
                <a href="add_book.php" class="btn btn-primary btn-sm">Add First Book</a>
            </div>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th style="width: 60px;">ID</th>
                        <th>Book Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th style="width: 170px; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <?php 
                            $cat_slug = strtolower(str_replace(' ', '-', $book['category']));
                            $in_stock = ($book['quantity'] > 0);
                        ?>
                        <tr>
                            <td>#<?php echo (int)$book['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($book['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($book['author']); ?></td>
                            <td>
                                <span class="category-badge <?php echo htmlspecialchars($cat_slug); ?>">
                                    <?php echo htmlspecialchars($book['category']); ?>
                                </span>
                            </td>
                            <td style="font-weight: 700; color: var(--success);">
                                $<?php echo number_format((float)$book['price'], 2); ?>
                            </td>
                            <td>
                                <span class="quantity-badge <?php echo $in_stock ? 'in-stock' : 'out-stock'; ?>">
                                    <?php echo (int)$book['quantity']; ?> in stock
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.4rem; justify-content: center;">
                                    <a 
                                        href="edit_book.php?id=<?php echo (int)$book['id']; ?>" 
                                        class="btn btn-warning btn-sm"
                                    >
                                        ✏️ Edit
                                    </a>

                                    <form 
                                        method="POST" 
                                        action="delete_book.php" 
                                        class="delete-book-form"
                                        data-book-title="<?php echo htmlspecialchars($book['title']); ?>"
                                        style="display: inline;"
                                    >
                                        <input type="hidden" name="id" value="<?php echo (int)$book['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            🗑️ Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
if ($conn) {
    close_db_connection($conn);
}
include "includes/footer.php";
?>
