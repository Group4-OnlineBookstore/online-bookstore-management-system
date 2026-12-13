<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('admin');

$pageUrl = BASE_URL . 'modules/book_stock/add.php';
$inventoryUrl = BASE_URL . 'modules/book_stock/inventory.php';
$error = '';
$flash = getFlashMessage();
$editValue = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editRequested = isset($_GET['edit']);
$editingBook = null;

if ($editRequested && $editValue !== false && $editValue !== null && $editValue > 0) {
    $stmt = $pdo->prepare('SELECT * FROM books WHERE book_id = :book_id LIMIT 1');
    $stmt->execute(['book_id' => $editValue]);
    $editingBook = $stmt->fetch() ?: null;
}

if ($editRequested && !$editingBook) {
    http_response_code(404);
    $error = 'The selected book could not be found.';
}

$formValues = $editingBook ?: [
    'title' => '',
    'author' => '',
    'price' => '',
    'category' => '',
    'year_published' => '',
    'description' => '',
    'book_image' => '',
    'stock_quantity' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        if ($action !== 'add_book' && $action !== 'update_book') {
            $error = 'Choose a valid book management action.';
        } else {
            $formValues = [
                'title' => is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '',
                'author' => is_string($_POST['author'] ?? null) ? trim($_POST['author']) : '',
                'price' => is_string($_POST['price'] ?? null) ? trim($_POST['price']) : '',
                'category' => is_string($_POST['category'] ?? null) ? trim($_POST['category']) : '',
                'year_published' => is_string($_POST['year_published'] ?? null) ? trim($_POST['year_published']) : '',
                'description' => is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '',
                'stock_quantity' => is_string($_POST['stock_quantity'] ?? null) ? trim($_POST['stock_quantity']) : '',
            ];

            $bookIdInput = is_string($_POST['book_id'] ?? null) ? $_POST['book_id'] : null;
            $bookId = filter_var($bookIdInput, FILTER_VALIDATE_INT);
            $price = $formValues['price'];
            $stock = filter_var($formValues['stock_quantity'], FILTER_VALIDATE_INT);
            $year = $formValues['year_published'] === ''
                ? null
                : (int) $formValues['year_published'];

            if ($action === 'update_book' && ($bookId === false || $bookId < 1)) {
                $error = 'Select a valid book to update.';
            } elseif (preg_match('/^.{1,200}$/u', $formValues['title']) !== 1) {
                $error = 'Enter a book title no longer than 200 characters.';
            } elseif (preg_match('/^.{1,150}$/u', $formValues['author']) !== 1) {
                $error = 'Enter an author name no longer than 150 characters.';
            } elseif (preg_match('/^\d+(?:\.\d{1,2})?$/D', $price) !== 1 || (float) $price > 99999999.99) {
                $error = 'Enter a valid price with no more than two decimal places.';
            } elseif ($stock === false || $stock < 0 || $stock > 2147483647) {
                $error = 'Enter a valid non-negative stock quantity.';
            } elseif ($formValues['year_published'] !== ''
                && (!ctype_digit($formValues['year_published']) || $year < 1901 || $year > 2155)) {
                $error = 'Enter a publication year between 1901 and 2155.';
            } elseif (strlen($formValues['category']) > 400 || preg_match('/^.{0,100}$/u', $formValues['category']) !== 1) {
                $error = 'Category must be no longer than 100 characters.';
            } else {
                $existingImage = null;
                if ($action === 'update_book') {
                    $stmt = $pdo->prepare('SELECT book_image FROM books WHERE book_id = :book_id LIMIT 1');
                    $stmt->execute(['book_id' => $bookId]);
                    $existingImage = $stmt->fetchColumn();

                    if ($existingImage === false) {
                        $error = 'The selected book could not be found.';
                    }
                }

                $uploadedImagePath = null;
                $imageUpload = $_FILES['book_image'] ?? null;
                if ($error === '' && $imageUpload !== null) {
                    if (!is_array($imageUpload) || !isset($imageUpload['error']) || !is_int($imageUpload['error'])) {
                        $error = 'The cover image upload could not be processed.';
                    } elseif ($imageUpload['error'] === UPLOAD_ERR_NO_FILE) {
                        $imageUpload = null;
                    } elseif ($imageUpload['error'] !== UPLOAD_ERR_OK) {
                        $error = in_array($imageUpload['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                            ? 'The cover image must be no larger than 5 MB.'
                            : 'The cover image upload failed. Please try again.';
                    } elseif (!isset($imageUpload['size'], $imageUpload['tmp_name'])
                        || !is_int($imageUpload['size'])
                        || !is_string($imageUpload['tmp_name'])
                        || $imageUpload['size'] < 1
                        || $imageUpload['size'] > 5 * 1024 * 1024
                        || !is_uploaded_file($imageUpload['tmp_name'])) {
                        $error = 'Choose a valid cover image no larger than 5 MB.';
                    } else {
                        $allowedImageTypes = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp',
                        ];
                        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                        $mimeType = $fileInfo->file($imageUpload['tmp_name']);
                        $imageDetails = isset($allowedImageTypes[$mimeType])
                            ? @getimagesize($imageUpload['tmp_name'])
                            : false;

                        if ($imageDetails === false || ($imageDetails['mime'] ?? '') !== $mimeType) {
                            $error = 'Choose a valid JPEG, PNG, or WebP cover image.';
                        } else {
                            $imageDirectory = __DIR__ . '/../../assets/images/books';
                            $imageFilename = 'book-' . bin2hex(random_bytes(16)) . '.' . $allowedImageTypes[$mimeType];
                            $imageDestination = $imageDirectory . DIRECTORY_SEPARATOR . $imageFilename;

                            if (!move_uploaded_file($imageUpload['tmp_name'], $imageDestination)) {
                                $error = 'The cover image could not be saved. Please try again.';
                            } else {
                                $uploadedImagePath = 'assets/images/books/' . $imageFilename;
                            }
                        }
                    }
                }

                if ($error === '') {
                    $bookData = [
                        'title' => $formValues['title'],
                        'author' => $formValues['author'],
                        'price' => $price,
                        'category' => $formValues['category'] === '' ? null : $formValues['category'],
                        'year_published' => $year,
                        'description' => $formValues['description'] === '' ? null : $formValues['description'],
                        'book_image' => $uploadedImagePath
                            ?? ($action === 'update_book' ? $existingImage : null),
                        'stock_quantity' => $stock,
                    ];
                    $successMessage = $action === 'add_book' ? 'Book added.' : 'Book details updated.';

                    try {
                        if ($action === 'add_book') {
                            $stmt = $pdo->prepare("
                                INSERT INTO books
                                    (title, author, price, category, year_published, description, book_image, stock_quantity)
                                VALUES
                                    (:title, :author, :price, :category, :year_published, :description, :book_image, :stock_quantity)
                            ");
                            $stmt->execute($bookData);
                        } else {
                            $bookData['book_id'] = $bookId;
                            $stmt = $pdo->prepare("
                                UPDATE books
                                SET title = :title,
                                    author = :author,
                                    price = :price,
                                    category = :category,
                                    year_published = :year_published,
                                    description = :description,
                                    book_image = :book_image,
                                    stock_quantity = :stock_quantity
                                WHERE book_id = :book_id
                            ");
                            $stmt->execute($bookData);

                            if ($stmt->rowCount() === 0) {
                                $stmt = $pdo->prepare('SELECT 1 FROM books WHERE book_id = :book_id');
                                $stmt->execute(['book_id' => $bookId]);
                                if (!$stmt->fetchColumn()) {
                                    $error = 'The selected book could not be found.';
                                }
                            }
                        }
                    } catch (PDOException $e) {
                        error_log('Book save failed: ' . $e->getMessage());
                        $error = 'Book details could not be saved. Check the values and try again.';
                    }

                    if ($error === '') {
                        setFlashMessage('success', $successMessage);
                        redirect($inventoryUrl);
                    }
                }

                if ($error !== '' && $uploadedImagePath !== null) {
                    $savedImage = __DIR__ . '/../../' . $uploadedImagePath;
                    if (is_file($savedImage) && !unlink($savedImage)) {
                        error_log('Unable to remove unused uploaded cover: ' . $savedImage);
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editingBook ? 'Edit Book' : 'Add New Book'; ?> | <?php echo e(APP_NAME); ?></title>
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
            <h1><?php echo $editingBook ? 'Edit Book' : 'Add New Book'; ?></h1>
            <p class="book-stock-intro"><?php echo $editingBook ? 'Update the book details, price, and available stock.' : 'Add a new title to the BookHaven collection.'; ?></p>
        </header>

        <?php if ($flash !== null): ?>
            <div class="auth-alert auth-alert-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="auth-alert auth-alert-error" role="alert"><?php echo e($error); ?></div>
        <?php endif; ?>

        <?php if (!$editRequested || $editingBook): ?>
            <section class="auth-panel book-stock-section">
                <form class="admin-book-form" method="post" enctype="multipart/form-data" action="<?php echo e($pageUrl . ($editingBook ? '?edit=' . (int) $editingBook['book_id'] : '')); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                    <input type="hidden" name="action" value="<?php echo $editingBook ? 'update_book' : 'add_book'; ?>">
                    <?php if ($editingBook): ?>
                        <input type="hidden" name="book_id" value="<?php echo (int) $editingBook['book_id']; ?>">
                    <?php endif; ?>
                    <div class="admin-book-fields">
                        <div class="auth-field">
                            <label for="title">Title</label>
                            <input type="text" id="title" name="title" maxlength="200" value="<?php echo e($formValues['title']); ?>" required>
                        </div>
                        <div class="auth-field">
                            <label for="author">Author</label>
                            <input type="text" id="author" name="author" maxlength="150" value="<?php echo e($formValues['author']); ?>" required>
                        </div>
                        <div class="auth-field">
                            <label for="price">Price (RM)</label>
                            <input type="number" id="price" name="price" min="0" max="99999999.99" step="0.01" value="<?php echo e($formValues['price']); ?>" required>
                        </div>
                        <div class="auth-field">
                            <label for="stock_quantity">Stock quantity</label>
                            <input type="number" id="stock_quantity" name="stock_quantity" min="0" max="2147483647" step="1" value="<?php echo e($formValues['stock_quantity']); ?>" required>
                        </div>
                        <div class="auth-field">
                            <label for="category">Category</label>
                            <input type="text" id="category" name="category" maxlength="100" value="<?php echo e($formValues['category'] ?? ''); ?>">
                        </div>
                        <div class="auth-field">
                            <label for="year_published">Publication year</label>
                            <input type="number" id="year_published" name="year_published" min="1901" max="2155" step="1" value="<?php echo e($formValues['year_published'] ?? ''); ?>">
                        </div>
                        <div class="auth-field admin-book-wide">
                            <label for="book_image">Cover image (JPEG, PNG, or WebP; maximum 5 MB)</label>
                            <input type="file" id="book_image" name="book_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="book-image-help">
                            <small class="admin-field-help" id="book-image-help">Optional. When editing, leave this empty to keep the current cover.</small>
                            <?php if ($editingBook && !empty($editingBook['book_image'])): ?>
                                <span class="admin-current-cover-label">Current cover</span>
                                <img class="admin-current-cover" src="<?php echo e(BASE_URL . ltrim($editingBook['book_image'], '/')); ?>" alt="Current cover for <?php echo e($editingBook['title']); ?>">
                            <?php endif; ?>
                        </div>
                        <div class="auth-field admin-book-wide">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="4"><?php echo e($formValues['description'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="admin-form-actions">
                        <button class="auth-btn" type="submit"><?php echo $editingBook ? 'Save Book Changes' : 'Add Book'; ?></button>
                        <a class="admin-cancel-link" href="<?php echo e($inventoryUrl); ?>">Cancel</a>
                    </div>
                </form>
            </section>
        <?php else: ?>
            <section class="auth-panel">
                <p>Return to the <a href="<?php echo e($inventoryUrl); ?>">book inventory</a> and select a book to edit.</p>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
</body>
</html>
