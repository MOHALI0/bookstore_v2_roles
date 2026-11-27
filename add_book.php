<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: add_book.php
 * Description: Manager-Only Add Book Page.
 * Features:
 *   - Enforces Manager role (require_manager())
 *   - Form fields: Title, Author, Category, Price, Quantity
 *   - Add Book & Reset buttons (Project 2 Requirement)
 *   - Required-field, positive price (> 0), quantity (>= 0) validation
 *   - MySQLi Prepared Statement insertion (Ch6 & Ch7)
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

require_manager();

$page_title = "Add Book";
$active_page = "add_book";

$categories_list = [
    "Computer Science",
    "Engineering",
    "Mathematics",
    "Science",
    "Literature"
];

$title = "";
$author = "";
$category = "";
$price = "";
$quantity = "1";
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : "";
    $author = isset($_POST['author']) ? trim($_POST['author']) : "";
    $category = isset($_POST['category']) ? trim($_POST['category']) : "";
    $price = isset($_POST['price']) ? trim($_POST['price']) : "";
    $quantity = isset($_POST['quantity']) ? trim($_POST['quantity']) : "";

    // Validation checks
    if ($title === "") {
        $errors[] = "Book Title is required.";
    }
    if ($author === "") {
        $errors[] = "Author name is required.";
    }
    if ($category === "" || !in_array($category, $categories_list)) {
        $errors[] = "Please select a valid Category from the list.";
    }
    if ($price === "" || !is_numeric($price) || (float)$price <= 0) {
        $errors[] = "Price must be a valid positive number greater than 0.00.";
    }
    if ($quantity === "" || (!filter_var($quantity, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]) && $quantity !== "0")) {
        $errors[] = "Quantity must be a valid non-negative integer (0 or more).";
    }

    if (empty($errors) && $conn) {
        $sql = "INSERT INTO books (title, author, category, price, quantity) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            $price_float = (float)$price;
            $quantity_int = (int)$quantity;
            mysqli_stmt_bind_param($stmt, "sssdi", $title, $author, $category, $price_float, $quantity_int);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: manage_books.php?msg=added");
                exit();
            } else {
                $errors[] = "Database insert failed: " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = "Failed to prepare query: " . mysqli_error($conn);
        }
    }
}

include "includes/header.php";
?>

<div class="form-container-card">
    <div class="form-header">
        <h2>➕ Add New Book (Manager)</h2>
        <p>Register a new title into the bookstore catalog.</p>
    </div>

    <!-- Error Messages -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <div>
                <div class="alert-title">⚠️ Please fix the following errors:</div>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- Add Book Form -->
    <form method="POST" action="add_book.php" id="book-form">
        <!-- Title -->
        <div class="form-group">
            <label for="title">Book Title <span style="color: var(--danger);">*</span></label>
            <input 
                type="text" 
                id="title" 
                name="title" 
                class="form-control" 
                placeholder="e.g., Artificial Intelligence: A Modern Approach" 
                value="<?php echo htmlspecialchars($title); ?>" 
                required
            >
        </div>

        <!-- Author -->
        <div class="form-group">
            <label for="author">Author Name <span style="color: var(--danger);">*</span></label>
            <input 
                type="text" 
                id="author" 
                name="author" 
                class="form-control" 
                placeholder="e.g., Stuart Russell & Peter Norvig" 
                value="<?php echo htmlspecialchars($author); ?>" 
                required
            >
        </div>

        <!-- Category -->
        <div class="form-group">
            <label for="category">Category <span style="color: var(--danger);">*</span></label>
            <select id="category" name="category" class="form-select" required>
                <option value="">-- Select a Category --</option>
                <?php foreach ($categories_list as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Price & Quantity -->
        <div class="form-row">
            <div class="form-group">
                <label for="price">Price ($) <span style="color: var(--danger);">*</span></label>
                <input 
                    type="number" 
                    id="price" 
                    name="price" 
                    class="form-control" 
                    step="0.01" 
                    min="0.01" 
                    placeholder="e.g., 99.00" 
                    value="<?php echo htmlspecialchars($price); ?>" 
                    required
                >
            </div>

            <div class="form-group">
                <label for="quantity">Quantity in Stock <span style="color: var(--danger);">*</span></label>
                <input 
                    type="number" 
                    id="quantity" 
                    name="quantity" 
                    class="form-control" 
                    step="1" 
                    min="0" 
                    placeholder="e.g., 10" 
                    value="<?php echo htmlspecialchars($quantity); ?>" 
                    required
                >
            </div>
        </div>

        <!-- Add Book and Reset Buttons (Project 2 Requirement) -->
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">
                ➕ Add Book
            </button>
            <button type="reset" class="btn btn-secondary">
                🔄 Reset Form
            </button>
            <a href="manage_books.php" class="btn btn-secondary" style="margin-left: auto;">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php
if ($conn) {
    close_db_connection($conn);
}
include "includes/footer.php";
?>
