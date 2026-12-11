<?php
// modules/shopping_cart/cart_functions.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- Helpers ---------- */

function cartResult(bool $ok, string $message): array
{
    return ['ok' => $ok, 'message' => $message];
}

function priceToCents($price): int
{
    return (int) round(((float) $price) * 100);
}

function isMemberSession(): bool
{
    return isLoggedIn() && getCurrentUserRole() === 'member';
}

/**
 * Runs $work inside a transaction. $work must return cartResult().
 * Commits on success, rolls back on failure or on any database error.
 */
function runInTransaction(PDO $pdo, callable $work): array
{
    try {
        $pdo->beginTransaction();
        $result = $work($pdo);

        if ($result['ok']) {
            $pdo->commit();
        } else {
            $pdo->rollBack();
        }

        return $result;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Cart error: ' . $e->getMessage());
        return cartResult(false, 'Something went wrong with your cart. Please try again.');
    }
}

/* ---------- Finding or creating the cart ---------- */

/**
 * Returns the active cart ID for the current visitor, or null if none exists.
 * Never creates a cart, so viewing the cart page does not write to the database.
 */
function findActiveCartId(PDO $pdo): ?int
{
    if (isMemberSession()) {
        $stmt = $pdo->prepare("
            SELECT cart_id
            FROM carts
            WHERE user_id = :owner AND status = 'active'
            ORDER BY cart_id DESC
            LIMIT 1
        ");
        $stmt->execute(['owner' => (int) $_SESSION['user_id']]);
    } else {
        $stmt = $pdo->prepare("
            SELECT cart_id
            FROM carts
            WHERE user_id IS NULL AND session_id = :owner AND status = 'active'
            LIMIT 1
        ");
        $stmt->execute(['owner' => session_id()]);
    }

    $cartId = $stmt->fetchColumn();

    return $cartId === false ? null : (int) $cartId;
}

function getOrCreateActiveCartId(PDO $pdo): int
{
    $cartId = findActiveCartId($pdo);

    if ($cartId !== null) {
        return $cartId;
    }

    if (isMemberSession()) {
        $stmt = $pdo->prepare("
            INSERT INTO carts (user_id, session_id, status)
            VALUES (:user_id, NULL, 'active')
        ");
        $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO carts (user_id, session_id, status)
            VALUES (NULL, :session_id, 'active')
        ");
        $stmt->execute(['session_id' => session_id()]);
    }

    return (int) $pdo->lastInsertId();
}

/**
 * Reads the current quantity of a book in a cart and locks the row.
 * Returns 0 if the book is not in the cart.
 */
function getLockedCartQuantity(PDO $pdo, int $cartId, int $bookId): int
{
    $stmt = $pdo->prepare("
        SELECT quantity
        FROM cart_items
        WHERE cart_id = :cart_id AND book_id = :book_id
        FOR UPDATE
    ");
    $stmt->execute(['cart_id' => $cartId, 'book_id' => $bookId]);

    $quantity = $stmt->fetchColumn();

    return $quantity === false ? 0 : (int) $quantity;
}

/* ---------- Reading the cart ---------- */

function getCartItems(PDO $pdo): array
{
    $cartId = findActiveCartId($pdo);

    if ($cartId === null) {
        return [];
    }

    // Prices and stock come from the books table, never from the browser.
    $stmt = $pdo->prepare("
        SELECT
            ci.book_id,
            ci.quantity,
            b.title,
            b.author,
            b.price,
            b.book_image,
            b.stock_quantity
        FROM cart_items ci
        INNER JOIN books b ON b.book_id = ci.book_id
        WHERE ci.cart_id = :cart_id
        ORDER BY b.title ASC
    ");
    $stmt->execute(['cart_id' => $cartId]);

    return $stmt->fetchAll();
}

/**
 * Calculates totals in cents to avoid floating-point rounding errors.
 * Total equals subtotal for now, because shipping and tax are not in the SRS yet.
 */
function calculateCartTotals(array $items): array
{
    $subtotalCents = 0;
    $itemCount = 0;
    $hasStockIssues = false;

    foreach ($items as $item) {
        $quantity = (int) $item['quantity'];

        $subtotalCents += priceToCents($item['price']) * $quantity;
        $itemCount += $quantity;

        if ($quantity > (int) $item['stock_quantity']) {
            $hasStockIssues = true;
        }
    }

    $subtotal = $subtotalCents / 100;

    return [
        'subtotal'         => $subtotal,
        'total'            => $subtotal,
        'item_count'       => $itemCount,
        'has_stock_issues' => $hasStockIssues,
    ];
}

function getCartCount(PDO $pdo): int
{
    return calculateCartTotals(getCartItems($pdo))['item_count'];
}

/* ---------- Changing the cart ---------- */

function addToCart(PDO $pdo, int $bookId, int $quantity): array
{
    if ($quantity < 1) {
        return cartResult(false, 'Please choose at least one copy.');
    }

    return runInTransaction($pdo, function (PDO $pdo) use ($bookId, $quantity) {

        // Lock the book so two shoppers cannot both claim the last copy.
        $stmt = $pdo->prepare("
            SELECT title, stock_quantity
            FROM books
            WHERE book_id = :book_id
            FOR UPDATE
        ");
        $stmt->execute(['book_id' => $bookId]);
        $book = $stmt->fetch();

        if (!$book) {
            return cartResult(false, 'That book could not be found.');
        }

        $stock = (int) $book['stock_quantity'];
        $cartId = getOrCreateActiveCartId($pdo);
        $current = getLockedCartQuantity($pdo, $cartId, $bookId);
        $newQuantity = $current + $quantity;

        if ($stock === 0) {
            return cartResult(false, "'{$book['title']}' is out of stock.");
        }

        if ($newQuantity > $stock) {
            return cartResult(
                false,
                "Only {$stock} copies of '{$book['title']}' are available. "
                . "You already have {$current} in your cart."
            );
        }

        if ($current > 0) {
            $stmt = $pdo->prepare("
                UPDATE cart_items
                SET quantity = :quantity
                WHERE cart_id = :cart_id AND book_id = :book_id
            ");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO cart_items (cart_id, book_id, quantity)
                VALUES (:cart_id, :book_id, :quantity)
            ");
        }

        $stmt->execute([
            'quantity' => $newQuantity,
            'cart_id'  => $cartId,
            'book_id'  => $bookId,
        ]);

        return cartResult(true, "'{$book['title']}' added to your cart.");
    });
}

/**
 * Sets an exact quantity. A quantity of 0 or less removes the book.
 */
function updateCartQuantity(PDO $pdo, int $bookId, int $quantity): array
{
    if ($quantity < 1) {
        return removeFromCart($pdo, $bookId);
    }

    $cartId = findActiveCartId($pdo);

    if ($cartId === null) {
        return cartResult(false, 'Your cart is empty.');
    }

    return runInTransaction($pdo, function (PDO $pdo) use ($cartId, $bookId, $quantity) {

        $stmt = $pdo->prepare("
            SELECT title, stock_quantity
            FROM books
            WHERE book_id = :book_id
            FOR UPDATE
        ");
        $stmt->execute(['book_id' => $bookId]);
        $book = $stmt->fetch();

        if (!$book) {
            return cartResult(false, 'That book could not be found.');
        }

        if (getLockedCartQuantity($pdo, $cartId, $bookId) === 0) {
            return cartResult(false, 'That book is not in your cart.');
        }

        $stock = (int) $book['stock_quantity'];

        if ($quantity > $stock) {
            return cartResult(false, "Only {$stock} copies of '{$book['title']}' are available.");
        }

        $stmt = $pdo->prepare("
            UPDATE cart_items
            SET quantity = :quantity
            WHERE cart_id = :cart_id AND book_id = :book_id
        ");
        $stmt->execute([
            'quantity' => $quantity,
            'cart_id'  => $cartId,
            'book_id'  => $bookId,
        ]);

        return cartResult(true, 'Quantity updated.');
    });
}

function removeFromCart(PDO $pdo, int $bookId): array
{
    $cartId = findActiveCartId($pdo);

    if ($cartId === null) {
        return cartResult(false, 'Your cart is empty.');
    }

    $stmt = $pdo->prepare("
        DELETE FROM cart_items
        WHERE cart_id = :cart_id AND book_id = :book_id
    ");
    $stmt->execute(['cart_id' => $cartId, 'book_id' => $bookId]);

    if ($stmt->rowCount() === 0) {
        return cartResult(false, 'That book is not in your cart.');
    }

    return cartResult(true, 'Book removed from your cart.');
}

/* ---------- Guest cart to member cart on login ---------- */

/**
 * Call this from login.php after a successful password check and BEFORE
 * session_regenerate_id(), because the guest cart is found by the old session ID.
 *
 * - If the member has no cart, the guest cart becomes theirs.
 * - If both carts have items, quantities are added together and capped at stock.
 */
function mergeGuestCartIntoMember(PDO $pdo, int $userId, string $guestSessionId): array
{
    if ($guestSessionId === '') {
        return cartResult(true, 'No guest cart to merge.');
    }

    return runInTransaction($pdo, function (PDO $pdo) use ($userId, $guestSessionId) {

        $stmt = $pdo->prepare("
            SELECT cart_id
            FROM carts
            WHERE user_id IS NULL AND session_id = :session_id AND status = 'active'
            FOR UPDATE
        ");
        $stmt->execute(['session_id' => $guestSessionId]);
        $guestCartId = $stmt->fetchColumn();

        if ($guestCartId === false) {
            return cartResult(true, 'No guest cart to merge.');
        }
        $guestCartId = (int) $guestCartId;

        $stmt = $pdo->prepare("
            SELECT cart_id
            FROM carts
            WHERE user_id = :user_id AND status = 'active'
            ORDER BY cart_id DESC
            LIMIT 1
            FOR UPDATE
        ");
        $stmt->execute(['user_id' => $userId]);
        $memberCartId = $stmt->fetchColumn();

        if ($memberCartId === false) {
            // The member has no cart, so the guest cart simply becomes theirs.
            $stmt = $pdo->prepare("
                UPDATE carts
                SET user_id = :user_id, session_id = NULL
                WHERE cart_id = :cart_id
            ");
            $stmt->execute(['user_id' => $userId, 'cart_id' => $guestCartId]);

            return cartResult(true, 'Cart restored.');
        }
        $memberCartId = (int) $memberCartId;

        $stmt = $pdo->prepare("
            SELECT ci.book_id, ci.quantity, b.stock_quantity
            FROM cart_items ci
            INNER JOIN books b ON b.book_id = ci.book_id
            WHERE ci.cart_id = :cart_id
        ");
        $stmt->execute(['cart_id' => $guestCartId]);
        $guestItems = $stmt->fetchAll();

        foreach ($guestItems as $item) {
            $bookId = (int) $item['book_id'];
            $stock = (int) $item['stock_quantity'];
            $existing = getLockedCartQuantity($pdo, $memberCartId, $bookId);
            $total = min($existing + (int) $item['quantity'], $stock);

            if ($total < 1) {
                continue;
            }

            if ($existing > 0) {
                $stmt = $pdo->prepare("
                    UPDATE cart_items
                    SET quantity = :quantity
                    WHERE cart_id = :cart_id AND book_id = :book_id
                ");
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO cart_items (cart_id, book_id, quantity)
                    VALUES (:cart_id, :book_id, :quantity)
                ");
            }

            $stmt->execute([
                'quantity' => $total,
                'cart_id'  => $memberCartId,
                'book_id'  => $bookId,
            ]);
        }

        // Deleting the guest cart also deletes its items (ON DELETE CASCADE).
        $stmt = $pdo->prepare("DELETE FROM carts WHERE cart_id = :cart_id");
        $stmt->execute(['cart_id' => $guestCartId]);

        return cartResult(true, 'Cart merged.');
    });
}