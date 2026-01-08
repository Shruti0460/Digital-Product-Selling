<?php
$page_title = 'Page Not Found';
require_once 'pages/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 text-center">
                <div class="error-icon mb-4">
                    <i class="fas fa-exclamation-triangle fa-5x text-warning"></i>
                </div>
                <h1 class="display-4 mb-4">404</h1>
                <h2 class="mb-3">Page Not Found</h2>
                <p class="text-muted mb-4">The page you're looking for doesn't exist or has been moved.</p>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-home me-2"></i>Go Home
                    </a>
                    <a href="index.php?page=products" class="btn btn-outline-primary">
                        <i class="fas fa-shopping-bag me-2"></i>Browse Products
                    </a>
                </div>
                
                <div class="mt-5">
                    <h5>Popular Pages</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-decoration-none">Home</a></li>
                        <li class="mb-2"><a href="index.php?page=products" class="text-decoration-none">Products</a></li>
                        <li class="mb-2"><a href="index.php?page=faq" class="text-decoration-none">FAQ</a></li>
                        <li class="mb-2"><a href="index.php?page=contact" class="text-decoration-none">Contact</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>
