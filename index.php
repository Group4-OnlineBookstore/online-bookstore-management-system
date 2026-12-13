<?php
require_once __DIR__ . '/includes/bootstrap.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo e(APP_NAME); ?> - Online Bookstore</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Stylesheets -->
    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/style.css">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/header.css?v=header-actions-2">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/navbar.css">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/footer.css">
</head>

<body>

    <!-- Website Header -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- Navigation Bar -->
    <?php include __DIR__ . '/includes/navbar.php'; ?>


    <!-- Main Content -->
    <main class="page-main">

        <section class="welcome-section">

            <div class="welcome-content">

                <!-- Welcome Label -->
                <span class="welcome-label">
                    Welcome to BookHaven
                </span>

                <!-- Main Heading -->
                <h1>
                    Where Every Book Carries a Story.
                </h1>

                <!-- Decorative Divider -->
                <div class="gold-divider">
                    <span>✦</span>
                </div>

                <!-- Description -->
                <p>
                    Step into a world of timeless classics,
                    inspiring ideas and unforgettable stories.
                    Discover the joy of reading with BookHaven.
                </p>

                <!-- Action Buttons -->
                <div class="welcome-buttons">

                    <a href="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php"
                       class="btn-primary">

                        Browse the Collection

                    </a>

                    <a href="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php"
                       class="btn-outline">

                        New Arrivals

                    </a>

                </div>

            </div>

        </section>

    </main>


    <!-- Website Footer -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>

</html>
