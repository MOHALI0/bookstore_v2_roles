<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: checkout.php
 * Description: Customer Checkout & Order Placement Page.
 * Features:
 *   - Enforces Customer login (Guests are redirected to login.php)
 *   - Displays selected books with adjustable quantities
 *   - Live JS grand total recalculation
 *   - Atomic MySQL Transaction (mysqli_begin_transaction) to deduct stock
 *     and record orders + line items safely without race conditions.
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

// Customer authentication enforcement (Guests cannot place orders)
require_login();

$page_title = "Checkout Order";
$active_page = "checkout";
$user = current_user();

$errors = [];
$selected_books = [];
$book_ids = [];

// Collect selected book IDs from GET or POST
if (isset($_POST['book_ids']) && is_array($_POST['book_ids'])) {
    $book_ids = array_map('intval', $_POST['book_ids']);
} elseif (isset($_GET['book_ids']) && is_array($_GET['book_ids'])) {
    $book_ids = array_map('intval', $_GET['book_ids']);
} elseif (isset($_GET['book_id'])) {
    $book_ids = [(int)$_GET['book_id']];
}

// Remove duplicates and zeros
$book_ids = array_values(array_filter(array_unique($book_ids), function ($id) {
    return $id > 0;
}));

if (empty($book_ids)) {
    header("Location: index.php");
    exit();
}

// --------------------------------------------------------------------
// 1. Fetch Selected Books from Database
// --------------------------------------------------------------------
if ($conn) {
    $in_placeholders = implode(',', array_fill(0, count($book_ids), '?'));
    $sql = "SELECT id, title, author, category, price, quantity FROM books WHERE id IN ($in_placeholders)";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        $types = str_repeat('i', count($book_ids));
        mysqli_stmt_bind_param($stmt, $types, ...$book_ids);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $selected_books[$row['id']] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}

if (empty($selected_books)) {
    header("Location: index.php");
    exit();
}

// --------------------------------------------------------------------
// 2. Process Order Placement (POST method)
// --------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    $ordered_quantities = $_POST['quantities'] ?? [];
    $order_items_to_save = [];
    $calculated_total = 0.0;

    // Validate quantities and stock
    foreach ($selected_books as $book_id => $book) {
        $qty = isset($ordered_quantities[$book_id]) ? (int)$ordered_quantities[$book_id] : 1;

        if ($qty < 1) {
            $errors[] = "Quantity for \"" . htmlspecialchars($book['title']) . "\" must be at least 1.";
            continue;
        }

        if ($qty > (int)$book['quantity']) {
            $errors[] = "Insufficient stock for \"" . htmlspecialchars($book['title']) . "\". Only " . (int)$book['quantity'] . " available.";
            continue;
        }

        $unit_price = (float)$book['price'];
        $subtotal = $unit_price * $qty;
        $calculated_total += $subtotal;

        $order_items_to_save[] = [
            'book_id'    => $book_id,
            'title'      => $book['title'],
            'quantity'   => $qty,
            'unit_price' => $unit_price,
            'subtotal'   => $subtotal
        ];
    }

    // If validation passed, execute transaction
    if (empty($errors) && !empty($order_items_to_save) && $conn) {
        // Begin Transaction (ACID compliance)
        mysqli_begin_transaction($conn);

        try {
            // Step A: Insert into orders table
            $order_stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'Completed')");
            if (!$order_stmt) {
                throw new Exception("Failed to prepare order statement: " . mysqli_error($conn));
            }
            $user_id = $user['id'];
            mysqli_stmt_bind_param($order_stmt, "id", $user_id, $calculated_total);
            mysqli_stmt_execute($order_stmt);
            $new_order_id = mysqli_insert_id($conn);
            mysqli_stmt_close($order_stmt);

            // Step B: Insert order items and deduct inventory
            $item_stmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, book_id, book_title, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
            $stock_stmt = mysqli_prepare($conn, "UPDATE books SET quantity = quantity - ? WHERE id = ? AND quantity >= ?");

            if (!$item_stmt || !$stock_stmt) {
                throw new Exception("Failed to prepare item or stock statement: " . mysqli_error($conn));
            }

            foreach ($order_items_to_save as $item) {
                // Insert item record
                mysqli_stmt_bind_param(
                    $item_stmt,
                    "iisidd",
                    $new_order_id,
                    $item['book_id'],
                    $item['title'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['subtotal']
                );
                mysqli_stmt_execute($item_stmt);

                // Deduct stock safely
                mysqli_stmt_bind_param($stock_stmt, "iii", $item['quantity'], $item['book_id'], $item['quantity']);
                mysqli_stmt_execute($stock_stmt);

                if (mysqli_stmt_affected_rows($stock_stmt) === 0) {
                    throw new Exception("Stock deduction failed for " . $item['title'] . ". Insufficient quantity.");
                }
            }

            mysqli_stmt_close($item_stmt);
            mysqli_stmt_close($stock_stmt);

            // Commit transaction
            mysqli_commit($conn);

            // Redirect to order confirmation page
            header("Location: order_success.php?order_id=" . $new_order_id);
            exit();

        } catch (Exception $ex) {
            mysqli_rollback($conn);
            $errors[] = "Order placement failed: " . $ex->getMessage();
        }
    }
}

include "includes/header.php";
?>

<div style="max-width: 900px; margin: 0 auto;">
    <div class="catalog-header-bar">
        <div>
            <h2>🛒 Review & Checkout Order</h2>
            <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.2rem;">
                Review your selected books, adjust quantities, and confirm your order.
            </p>
        </div>
        <a href="index.php" class="btn btn-secondary btn-sm">
            ← Back to Catalog
        </a>
    </div>

    <!-- Error Messages -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <div>
                <div class="alert-title">⚠️ Order could not be completed:</div>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php" id="checkout-form">
        <input type="hidden" name="action" value="place_order">

        <!-- Table of Selected Books -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Book Title</th>
                            <th>Author</th>
                            <th style="width: 110px;">Unit Price</th>
                            <th style="width: 140px;">Quantity</th>
                            <th style="width: 120px; text-align: right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                            $initial_grand_total = 0.0;
                            foreach ($selected_books as $book): 
                                $b_id = $book['id'];
                                $u_price = (float)$book['price'];
                                $stock = (int)$book['quantity'];
                                $initial_qty = 1;
                                $sub = $u_price * $initial_qty;
                                $initial_grand_total += $sub;
                        ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                    <input type="hidden" name="book_ids[]" value="<?php echo $b_id; ?>">
                                    <div style="font-size: 0.8rem; color: var(--text-muted);">
                                        Category: <?php echo htmlspecialchars($book['category']); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td style="font-weight: 600; color: var(--success);">
                                    $<?php echo number_format($u_price, 2); ?>
                                </td>
                                <td>
                                    <input 
                                        type="number" 
                                        name="quantities[<?php echo $b_id; ?>]" 
                                        class="form-control checkout-qty-input" 
                                        data-book-id="<?php echo $b_id; ?>"
                                        data-unit-price="<?php echo $u_price; ?>"
                                        min="1" 
                                        max="<?php echo $stock; ?>" 
                                        value="<?php echo $initial_qty; ?>" 
                                        style="max-width: 90px;"
                                        required
                                    >
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.2rem;">
                                        Max: <?php echo $stock; ?> available
                                    </div>
                                </td>
                                <td style="text-align: right; font-weight: 700; color: var(--text-main);" id="subtotal-<?php echo $b_id; ?>">
                                    $<?php echo number_format($sub, 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background-color: #f8fafc; font-size: 1.1rem;">
                            <td colspan="4" style="text-align: right; font-weight: 700; padding: 1rem 1.2rem;">
                                Total Amount:
                            </td>
                            <td style="text-align: right; font-weight: 800; color: var(--success); padding: 1rem 1.2rem;" id="checkout-grand-total">
                                $<?php echo number_format($initial_grand_total, 2); ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Customer & Order Placement Card -->
        <div class="form-container-card" style="max-width: 100%; margin-top: 1.5rem;">
            <div class="form-header" style="margin-bottom: 1rem;">
                <h3>Customer Information</h3>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Customer Name</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                </div>
            </div>

            <div class="form-buttons" style="justify-content: flex-end;">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-success" style="padding: 0.75rem 2rem; font-size: 1rem;">
                    ✅ Confirm & Place Order
                </button>
            </div>
        </div>
    </form>
</div>

<?php
if ($conn) {
    close_db_connection($conn);
}
include "includes/footer.php";
?>
