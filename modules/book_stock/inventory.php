<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('admin');

$inventoryUrl = BASE_URL . 'modules/book_stock/inventory.php';
$error = '';
$flash = getFlashMessage();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } elseif (($_POST['action'] ?? '') !== 'delete_book') {
        $error = 'Choose a valid inventory action.';
    } else {
        $bookIdInput = is_string($_POST['book_id'] ?? null) ? $_POST['book_id'] : null;
        $bookId = filter_var($bookIdInput, FILTER_VALIDATE_INT);

        if ($bookId === false || $bookId < 1) {
            $error = 'Select a valid book to delete.';
        } else {
            try {
                $stmt = $pdo->prepare('DELETE FROM books WHERE book_id = :book_id');
                $stmt->execute(['book_id' => $bookId]);

                if ($stmt->rowCount() === 0) {
                    $error = 'The selected book could not be found.';
                } else {
                    setFlashMessage('success', 'Book deleted.');
                    redirect($inventoryUrl);
                }
            } catch (PDOException $e) {
                error_log('Book deletion failed: ' . $e->getMessage());
                $error = $e->getCode() === '23000'
                    ? 'This book cannot be deleted while it is referenced by a cart or transaction.'
                    : 'The book could not be deleted. Please try again.';
            }
        }
    }
}

$stmt = $pdo->query("
    SELECT book_id, title, author, price, category, year_published, stock_quantity
    FROM books
    ORDER BY title ASC, book_id ASC
");
$books = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Inventory | <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/header.css?v=admin-design-3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css?v=admin-design-3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin-shell.css?v=admin-design-3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/footer.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/authentication/css/auth.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/book_stock/book_stock.css?v=admin-book-heading-2">
</head>
<body>
    <?php include __DIR__ . '/../../includes/admin-header.php'; ?>
    <?php include __DIR__ . '/../../includes/admin-navbar.php'; ?>

    <main class="page-main auth-dashboard-wrap book-stock-page">
        <header class="book-stock-heading">
            <h1>Book Inventory</h1>
            <p class="book-stock-intro">Manage book details, prices, and stock quantities.</p>
            <a class="auth-btn book-stock-add-link" href="<?php echo e(BASE_URL . 'modules/book_stock/add.php'); ?>">Add New Book</a>
        </header>

        <?php if ($flash !== null): ?>
            <div class="auth-alert auth-alert-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="auth-alert auth-alert-error" role="alert"><?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="auth-panel book-stock-section">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Title</th><th>Author</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td><?php echo e($book['title']); ?></td>
                                <td><?php echo e($book['author']); ?></td>
                                <td><?php echo e($book['category'] ?? 'Uncategorised'); ?></td>
                                <td>RM <?php echo e(number_format((float) $book['price'], 2)); ?></td>
                                <td><?php echo e($book['stock_quantity']); ?></td>
                                <td class="admin-book-actions">
                                    <a class="admin-action-link" href="<?php echo e(BASE_URL . 'modules/book_stock/add.php?edit=' . (int) $book['book_id']); ?>">Edit</a>
                                    <form method="post" action="<?php echo e($inventoryUrl); ?>" onsubmit="return confirm('Delete this book?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                                        <input type="hidden" name="action" value="delete_book">
                                        <input type="hidden" name="book_id" value="<?php echo (int) $book['book_id']; ?>">
                                        <button class="admin-delete-button" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$books): ?>
                            <tr><td colspan="6">No books have been added yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
</body>
</html>
