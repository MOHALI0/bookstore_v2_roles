<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: edit_book.php
 * Description: Manager-Only Edit Book Page.
 * Features:
 *   - Enforces Manager role (require_manager())
 *   - Pre-populates book details
 *   - Prepared statement UPDATE query (Ch6 & Ch7)
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

require_manager();

$page_title = "Edit Book";
$active_page = "edit_book";

$categories_list = [
    "Computer Science",
    "Engineering",
    "Mathematics",
    "Science",
    "Literature"
];

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($book_id <= 0) {
    header("Location: manage_books.php?msg=not_found");
    exit();
}

$book = null;
$errors = [];

// Fetch current book details
if ($conn) {
    $stmt = mysqli_prepare($conn, "SELECT id, title, author, category, price, quantity FROM books WHERE id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $book_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $book = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }
}

if (!$book) {
    header("Location: manage_books.php?msg=not_found");
    exit();
}

$title = $book['title'];
$author = $book['author'];
$category = $book['category'];
$price = $book['price'];
$quantity = $book['quantity'];

// Process form update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : "";
    $author = isset($_POST['author']) ? trim($_POST['author']) : "";
    $category = isset($_POST['category']) ? trim($_POST['category']) : "";
    $price = isset($_POST['price']) ? trim($_POST['price']) : "";
    $quantity = isset($_POST['quantity']) ? trim($_POST['quantity']) : "";

    if ($title === "") {
        $errors[] = "Book Title is required.";
    }
    if ($author === "") {
        $errors[] = "Author name is required.";
    }
    if ($category === "" || !in_array($category, $categories_list)) {
        $errors[] = "Please select a valid Category.";
    }
    if ($price === "" || !is_numeric($price) || (float)$price <= 0) {
        $errors[] = "Price must be a valid positive number greater than 0.00.";
    }
    if ($quantity === "" || (!filter_var($quantity, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]) && $quantity !== "0")) {
        $errors[] = "Quantity must be a non-negative integer (0 or more).";
    }

    if (empty($errors) && $conn) {
        $sql = "UPDATE books SET title = ?, author = ?, category = ?, price = ?, quantity = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            $price_float = (float)$price;
            $quantity_int = (int)$quantity;
            mysqli_stmt_bind_param($stmt, "sssdii", $title, $author, $category, $price_float, $quantity_int, $book_id);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: manage_books.php?msg=updated");
                exit();
            } else {
                $errors[] = "Database update failed: " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = "Database preparation failed: " . mysqli_error($conn);
        }
    }
}

include "includes/header.php";
?>

<div class="form-container-card">
    <div class="form-header">
        <h2>✏️ Edit Book #<?php echo $book_id; ?></h2>
        <p>Update title, pricing, or stock quantities.</p>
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

    <!-- Edit Form -->
    <form method="POST" action="edit_book.php?id=<?php echo $book_id; ?>" id="book-form">
        <div class="form-group">
            <label for="title">Book Title <span style="color: var(--danger);">*</span></label>
            <input 
                type="text" 
                id="title" 
                name="title" 
                class="form-control" 
                value="<?php echo htmlspecialchars($title); ?>" 
                required
            >
        </div>

        <div class="form-group">
            <label for="author">Author Name <span style="color: var(--danger);">*</span></label>
            <input 
                type="text" 
                id="author" 
                name="author" 
                class="form-control" 
                value="<?php echo htmlspecialchars($author); ?>" 
                required
            >
        </div>

        <div class="form-group">
            <label for="category">Category <span style="color: var(--danger);">*</span></label>
            <select id="category" name="category" class="form-select" required>
                <?php foreach ($categories_list as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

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
                    value="<?php echo htmlspecialchars($quantity); ?>" 
                    required
                >
            </div>
        </div>

        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">
                💾 Save Changes
            </button>
            <a href="manage_books.php" class="btn btn-secondary">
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
