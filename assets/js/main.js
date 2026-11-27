/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: assets/js/main.js
 * Description: Client-side JavaScript for:
 *   1. Live dynamic price calculation of selected books in catalog.
 *   2. Selection handling for checkout / purchase flow.
 *   3. Delete confirmation dialog before deleting books (Ch6/Ch7).
 *   4. Dynamic checkout price recalculation when changing quantities.
 * ====================================================================
 */

const CURRENCY_SYMBOL = "$";

document.addEventListener("DOMContentLoaded", function () {
    initCatalogPriceCalculator();
    initDeleteConfirmation();
    initCheckoutRecalculator();
});

/**
 * --------------------------------------------------------------------
 * 1. Catalog Live Total Price Calculator (Project 2 Requirement)
 * --------------------------------------------------------------------
 */
function initCatalogPriceCalculator() {
    const bookCheckboxes = document.querySelectorAll(".card-select-checkbox");
    const totalAmountElement = document.getElementById("selected-total-amount");
    const totalCountElement = document.getElementById("selected-total-count");
    const checkoutBtn = document.getElementById("checkout-btn");
    const checkoutForm = document.getElementById("selected-checkout-form");
    const clearSelectionBtn = document.getElementById("clear-selection-btn");
    const selectAllBtn = document.getElementById("select-all-btn");

    if (!bookCheckboxes.length || !totalAmountElement || !totalCountElement) {
        return;
    }

    function calculateTotal() {
        let total = 0.0;
        let count = 0;
        let selectedBookIds = [];

        bookCheckboxes.forEach(function (checkbox) {
            const card = checkbox.closest(".book-card");
            if (checkbox.checked) {
                const price = parseFloat(checkbox.getAttribute("data-price")) || 0;
                const bookId = checkbox.getAttribute("data-book-id");
                total += price;
                count++;
                if (bookId) selectedBookIds.push(bookId);
                if (card) card.classList.add("is-selected");
            } else {
                if (card) card.classList.remove("is-selected");
            }
        });

        // Update UI displays
        totalAmountElement.textContent = CURRENCY_SYMBOL + total.toFixed(2);
        totalCountElement.textContent = count;

        // Enable or disable the Checkout button
        if (checkoutBtn) {
            if (count > 0) {
                checkoutBtn.removeAttribute("disabled");
                checkoutBtn.style.opacity = "1";
                checkoutBtn.style.pointerEvents = "auto";
            } else {
                checkoutBtn.setAttribute("disabled", "true");
                checkoutBtn.style.opacity = "0.5";
                checkoutBtn.style.pointerEvents = "none";
            }
        }

        // Keep hidden inputs synced in checkout form
        if (checkoutForm) {
            const hiddenContainer = document.getElementById("selected-books-hidden-inputs");
            if (hiddenContainer) {
                hiddenContainer.innerHTML = "";
                selectedBookIds.forEach(function (id) {
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = "book_ids[]";
                    input.value = id;
                    hiddenContainer.appendChild(input);
                });
            }
        }
    }

    bookCheckboxes.forEach(function (checkbox) {
        checkbox.addEventListener("change", calculateTotal);
    });

    if (clearSelectionBtn) {
        clearSelectionBtn.addEventListener("click", function () {
            bookCheckboxes.forEach(function (cb) {
                cb.checked = false;
                const card = cb.closest(".book-card");
                if (card) card.classList.remove("is-selected");
            });
            calculateTotal();
        });
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener("click", function () {
            bookCheckboxes.forEach(function (cb) {
                if (!cb.disabled) {
                    cb.checked = true;
                    const card = cb.closest(".book-card");
                    if (card) card.classList.add("is-selected");
                }
            });
            calculateTotal();
        });
    }

    calculateTotal();
}

/**
 * --------------------------------------------------------------------
 * 2. Delete Confirmation Dialog (Project 2 Requirement)
 * --------------------------------------------------------------------
 */
function initDeleteConfirmation() {
    const deleteForms = document.querySelectorAll(".delete-book-form");
    deleteForms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const bookTitle = form.getAttribute("data-book-title") || "this book";
            const confirmed = confirm(
                "Are you sure you want to permanently delete \"" + bookTitle + "\"?\n\nThis action cannot be undone."
            );
            if (!confirmed) {
                event.preventDefault();
            }
        });
    });
}

/**
 * --------------------------------------------------------------------
 * 3. Checkout Page Dynamic Recalculation
 * --------------------------------------------------------------------
 */
function initCheckoutRecalculator() {
    const qtyInputs = document.querySelectorAll(".checkout-qty-input");
    const grandTotalEl = document.getElementById("checkout-grand-total");

    if (!qtyInputs.length || !grandTotalEl) return;

    function recalculateCheckout() {
        let grandTotal = 0.0;
        qtyInputs.forEach(function (input) {
            const unitPrice = parseFloat(input.getAttribute("data-unit-price")) || 0;
            const maxStock = parseInt(input.getAttribute("max"), 10) || 1;
            let qty = parseInt(input.value, 10);

            if (isNaN(qty) || qty < 1) qty = 1;
            if (qty > maxStock) qty = maxStock;
            input.value = qty;

            const subtotal = unitPrice * qty;
            grandTotal += subtotal;

            const subtotalEl = document.getElementById("subtotal-" + input.getAttribute("data-book-id"));
            if (subtotalEl) {
                subtotalEl.textContent = CURRENCY_SYMBOL + subtotal.toFixed(2);
            }
        });

        grandTotalEl.textContent = CURRENCY_SYMBOL + grandTotal.toFixed(2);
    }

    qtyInputs.forEach(function (input) {
        input.addEventListener("input", recalculateCheckout);
        input.addEventListener("change", recalculateCheckout);
    });

    recalculateCheckout();
}
