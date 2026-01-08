<?php
$page_title = 'Product Details';
require_once 'pages/header.php';

$product_id = (int)($_GET['id'] ?? 0);
if ($product_id <= 0) {
    $_SESSION['error'] = 'Product not found';
    redirect('index.php?page=products');
}

$product = get_product_by_id($product_id);
if (!$product) {
    $_SESSION['error'] = 'Product not found';
    redirect('index.php?page=products');
}

// Increment view count
$conn->query("UPDATE products SET views = views + 1 WHERE id = $product_id");

// Get related products
$related_products = get_all_products(4, $product['category']);

// Get product screenshots
$screenshots_sql = "SELECT * FROM product_screenshots WHERE product_id = ? ORDER BY sort_order";
$stmt = $conn->prepare($screenshots_sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$screenshots = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="bg-light py-3">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="index.php?page=products">Products</a></li>
            <li class="breadcrumb-item"><a href="index.php?page=products&category=<?php echo urlencode($product['category']); ?>"><?php echo htmlspecialchars($product['category']); ?></a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['title']); ?></li>
        </ol>
    </div>
</nav>

<!-- Product Detail Section -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <!-- Product Images -->
            <div class="col-lg-6 mb-4">
                <div class="product-gallery">
                    <!-- Main Image -->
                    <div class="main-image mb-3">
                        <img id="main-product-image" 
                             src="<?php echo $product['image'] ?: 'https://via.placeholder.com/600x400/e5e7eb/6b7280?text=Product'; ?>" 
                             alt="<?php echo htmlspecialchars($product['title']); ?>" 
                             class="img-fluid rounded-3">
                    </div>
                    
                    <!-- Thumbnail Gallery -->
                    <?php if (!empty($screenshots)): ?>
                        <div class="thumbnail-gallery">
                            <div class="row g-2">
                                <div class="col-3">
                                    <img src="<?php echo $product['image'] ?: 'https://via.placeholder.com/150x150/e5e7eb/6b7280?text=Main'; ?>" 
                                         alt="Main Image" 
                                         class="img-fluid rounded thumbnail active"
                                         onclick="changeMainImage(this, '<?php echo $product['image'] ?: 'https://via.placeholder.com/600x400/e5e7eb/6b7280?text=Product'; ?>')">
                                </div>
                                <?php foreach ($screenshots as $screenshot): ?>
                                    <div class="col-3">
                                        <img src="<?php echo $screenshot['image']; ?>" 
                                             alt="Screenshot <?php echo $screenshot['sort_order']; ?>" 
                                             class="img-fluid rounded thumbnail"
                                             onclick="changeMainImage(this, '<?php echo $screenshot['image']; ?>')">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Product Info -->
            <div class="col-lg-6 mb-4">
                <div class="product-info">
                    <!-- Badges -->
                    <div class="mb-3">
                        <?php if ($product['featured']): ?>
                            <span class="badge bg-danger me-2">Featured</span>
                        <?php endif; ?>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category']); ?></span>
                        <?php if ($product['sales'] > 0): ?>
                            <span class="badge bg-success ms-2"><?php echo $product['sales']; ?> sold</span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Title -->
                    <h1 class="mb-3"><?php echo htmlspecialchars($product['title']); ?></h1>
                    
                    <!-- Price -->
                    <div class="price-section mb-4">
                        <div class="d-flex align-items-baseline">
                            <span class="price-tag me-3">$<?php echo number_format($product['price'], 2); ?></span>
                            <?php if ($product['sales'] > 0): ?>
                                <small class="text-muted">
                                    <i class="fas fa-shopping-cart me-1"></i>
                                    <?php echo $product['sales']; ?> purchases
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Description -->
                    <div class="description-section mb-4">
                        <h5>Description</h5>
                        <div class="text-muted">
                            <?php 
                            $description = nl2br(htmlspecialchars($product['description']));
                            echo $description;
                            ?>
                        </div>
                    </div>
                    
                    <!-- Product Features -->
                    <div class="features-section mb-4">
                        <h5>Product Features</h5>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i>Instant download after purchase</li>
                            <li><i class="fas fa-check text-success me-2"></i>Secure payment processing</li>
                            <li><i class="fas fa-check text-success me-2"></i>Lifetime updates included</li>
                            <li><i class="fas fa-check text-success me-2"></i>24/7 customer support</li>
                            <li><i class="fas fa-check text-success me-2"></i><?php echo $product['download_limit']; ?> download attempts</li>
                        </ul>
                    </div>
                    
                    <!-- File Information -->
                    <?php if ($product['file_name']): ?>
                        <div class="file-info-section mb-4">
                            <h5>File Information</h5>
                            <div class="bg-light p-3 rounded">
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted">File Name:</small><br>
                                        <strong><?php echo htmlspecialchars($product['file_name']); ?></strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">File Size:</small><br>
                                        <strong><?php echo number_format($product['file_size'] / 1024 / 1024, 2); ?> MB</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Purchase Actions -->
                    <div class="purchase-actions">
                        <?php if (is_logged_in()): ?>
                            <div class="row g-2 mb-3">
                                <div class="col-md-8">
                                    <button onclick="addToCart(<?php echo $product['id']; ?>)" class="btn btn-primary btn-lg w-100">
                                        <i class="fas fa-cart-plus me-2"></i>Add to Cart
                                    </button>
                                </div>
                                <div class="col-md-4">
                                    <button onclick="buyNow(<?php echo $product['id']; ?>)" class="btn btn-success btn-lg w-100">
                                        <i class="fas fa-bolt me-2"></i>Buy Now
                                    </button>
                                </div>
                            </div>
                            
                            <div class="text-center">
                                <small class="text-muted">
                                    <i class="fas fa-shield-alt me-1"></i>
                                    Secure checkout • Instant download • 30-day money-back guarantee
                                </small>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i>Login Required</h6>
                                <p class="mb-2">Please login to purchase this product.</p>
                                <a href="index.php?page=login" class="btn btn-primary me-2">
                                    <i class="fas fa-sign-in-alt me-1"></i>Login
                                </a>
                                <a href="index.php?page=register" class="btn btn-outline-primary">
                                    <i class="fas fa-user-plus me-1"></i>Sign Up
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Product Tabs -->
        <div class="row mt-5">
            <div class="col-12">
                <ul class="nav nav-tabs" id="productTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button">
                            <i class="fas fa-info-circle me-2"></i>Product Details
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="requirements-tab" data-bs-toggle="tab" data-bs-target="#requirements" type="button">
                            <i class="fas fa-cog me-2"></i>Requirements
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button">
                            <i class="fas fa-star me-2"></i>Reviews (0)
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content mt-3" id="productTabsContent">
                    <!-- Product Details Tab -->
                    <div class="tab-pane fade show active" id="details" role="tabpanel">
                        <div class="row">
                            <div class="col-md-8">
                                <h5>Full Description</h5>
                                <div class="text-muted">
                                    <?php 
                                    $full_description = nl2br(htmlspecialchars($product['description']));
                                    echo $full_description;
                                    ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <h5>Quick Info</h5>
                                <table class="table table-sm">
                                    <tr>
                                        <td><strong>Category:</strong></td>
                                        <td><?php echo htmlspecialchars($product['category']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Price:</strong></td>
                                        <td>$<?php echo number_format($product['price'], 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Downloads:</strong></td>
                                        <td><?php echo $product['download_limit']; ?> attempts</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Added:</strong></td>
                                        <td><?php echo date('M j, Y', strtotime($product['created_at'])); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Views:</strong></td>
                                        <td><?php echo number_format($product['views']); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Requirements Tab -->
                    <div class="tab-pane fade" id="requirements" role="tabpanel">
                        <h5>System Requirements</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Minimum Requirements</h6>
                                <ul>
                                    <li>Modern web browser (Chrome, Firefox, Safari, Edge)</li>
                                    <li>Stable internet connection for download</li>
                                    <li>Sufficient disk space for file storage</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>Recommended Requirements</h6>
                                <ul>
                                    <li>Latest version of your preferred browser</li>
                                    <li>High-speed internet connection</li>
                                    <li>Additional storage for updates</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews" role="tabpanel">
                        <div class="text-center py-5">
                            <i class="fas fa-star fa-3x text-muted mb-3"></i>
                            <h5>No Reviews Yet</h5>
                            <p class="text-muted">Be the first to review this product!</p>
                            <?php if (is_logged_in()): ?>
                                <button class="btn btn-primary" onclick="showReviewForm()">
                                    <i class="fas fa-pen me-2"></i>Write a Review
                                </button>
                            <?php else: ?>
                                <a href="index.php?page=login" class="btn btn-primary">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login to Review
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if (!empty($related_products)): ?>
            <div class="related-products mt-5">
                <h3 class="mb-4">Related Products</h3>
                <div class="row">
                    <?php foreach ($related_products as $related): ?>
                        <?php if ($related['id'] !== $product['id']): ?>
                            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                                <div class="card h-100">
                                    <img src="<?php echo $related['image'] ?: 'https://via.placeholder.com/300x200/e5e7eb/6b7280?text=Product'; ?>" 
                                         alt="<?php echo htmlspecialchars($related['title']); ?>" 
                                         class="card-img-top">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($related['title']); ?></h6>
                                        <p class="card-text text-muted small">
                                            <?php echo substr(htmlspecialchars($related['description']), 0, 60) . '...'; ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="price-tag">$<?php echo number_format($related['price'], 2); ?></span>
                                            <a href="index.php?page=product&id=<?php echo $related['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                View
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>

<script>
// Image gallery
function changeMainImage(thumbnail, imageSrc) {
    document.getElementById('main-product-image').src = imageSrc;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
    });
    thumbnail.classList.add('active');
}

// Add to cart
function addToCart(productId) {
    cartManager.addToCart(productId);
}

// Buy now (direct to checkout)
function buyNow(productId) {
    // Add to cart first, then redirect to checkout
    cartManager.addToCart(productId).then(() => {
        window.location.href = 'index.php?page=checkout';
    });
}

// Review form (placeholder)
function showReviewForm() {
    alert('Review functionality will be implemented soon!');
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<style>
.thumbnail {
    cursor: pointer;
    opacity: 0.6;
    transition: opacity 0.3s ease;
    border: 2px solid transparent;
}

.thumbnail:hover,
.thumbnail.active {
    opacity: 1;
    border-color: var(--primary-color);
}

.main-image img {
    width: 100%;
    height: auto;
    object-fit: cover;
}

.product-gallery {
    position: sticky;
    top: 80px;
}

@media (max-width: 768px) {
    .product-gallery {
        position: relative;
        top: 0;
    }
}
</style>
