<?php
$page_title = 'Home';
require_once 'pages/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-content fade-in">
                    <h1 class="display-4 fw-bold mb-4">Premium Digital Products Marketplace</h1>
                    <p class="lead mb-4">Discover high-quality software, templates, e-books, and digital resources to accelerate your success.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="index.php?page=products" class="btn btn-light btn-lg">
                            <i class="fas fa-shopping-bag me-2"></i>Explore Products
                        </a>
                        <a href="#featured" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-star me-2"></i>Featured Items
                        </a>
                    </div>
                    
                    <div class="row mt-5">
                        <div class="col-4">
                            <div class="text-center">
                                <h3 class="text-white fw-bold">1000+</h3>
                                <p class="text-white-50">Digital Products</p>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-center">
                                <h3 class="text-white fw-bold">50K+</h3>
                                <p class="text-white-50">Happy Customers</p>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-center">
                                <h3 class="text-white fw-bold">24/7</h3>
                                <p class="text-white-50">Support</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image text-center">
                    <img src="https://via.placeholder.com/500x400/4f46e5/ffffff?text=Digital+Products" alt="Digital Products" class="img-fluid rounded-3 shadow-lg">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section id="featured" class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Featured Products</h2>
            <p class="lead text-muted">Hand-picked digital products just for you</p>
        </div>
        
        <div class="row">
            <?php
            $featured_products = get_all_products(8);
            if (empty($featured_products)):
            ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No featured products available at the moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($featured_products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="product-card card h-100">
                            <?php if ($product['featured']): ?>
                                <span class="product-badge">Featured</span>
                            <?php endif; ?>
                            
                            <div class="overflow-hidden">
                                <img src="<?php echo $product['image'] ?: 'https://via.placeholder.com/300x200/e5e7eb/6b7280?text=Product'; ?>" 
                                     alt="<?php echo htmlspecialchars($product['title']); ?>" 
                                     class="card-img-top">
                            </div>
                            
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['title']); ?></h5>
                                <p class="card-text text-muted small"><?php echo substr(htmlspecialchars($product['description']), 0, 100) . '...'; ?></p>
                                
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="price-tag">$<?php echo number_format($product['price'], 2); ?></span>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category']); ?></span>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="index.php?page=product&id=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i>View Details
                                        </a>
                                        <?php if (is_logged_in()): ?>
                                            <button onclick="addToCart(<?php echo $product['id']; ?>)" class="btn btn-primary btn-sm">
                                                <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                            </button>
                                        <?php else: ?>
                                            <a href="index.php?page=login" class="btn btn-primary btn-sm">
                                                <i class="fas fa-sign-in-alt me-1"></i>Login to Buy
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="index.php?page=products" class="btn btn-primary btn-lg">
                View All Products <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Browse Categories</h2>
            <p class="lead text-muted">Find exactly what you're looking for</p>
        </div>
        
        <div class="row">
            <?php
            $categories = get_categories();
            $category_icons = [
                'Software' => 'fa-laptop-code',
                'E-books' => 'fa-book',
                'Templates' => 'fa-palette',
                'Graphics' => 'fa-image',
                'Courses' => 'fa-graduation-cap'
            ];
            
            foreach ($categories as $category):
                $icon = $category_icons[$category['category']] ?? 'fa-folder';
            ?>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-4">
                    <a href="index.php?page=products&category=<?php echo urlencode($category['category']); ?>" class="text-decoration-none">
                        <div class="card text-center h-100 category-card">
                            <div class="card-body">
                                <div class="mb-3">
                                    <i class="fas <?php echo $icon; ?> fa-3x text-primary"></i>
                                </div>
                                <h6 class="card-title text-dark"><?php echo htmlspecialchars($category['category']); ?></h6>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Why Choose Us</h2>
            <p class="lead text-muted">Experience the best digital product marketplace</p>
        </div>
        
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="text-center">
                    <div class="mb-3">
                        <div class="feature-icon bg-primary bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                            <i class="fas fa-shield-alt fa-2x"></i>
                        </div>
                    </div>
                    <h4>Secure Payments</h4>
                    <p class="text-muted">Your transactions are protected with industry-standard encryption and secure payment gateways.</p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="text-center">
                    <div class="mb-3">
                        <div class="feature-icon bg-success bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                            <i class="fas fa-download fa-2x"></i>
                        </div>
                    </div>
                    <h4>Instant Downloads</h4>
                    <p class="text-muted">Get immediate access to your purchased products. No waiting, no hassle.</p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="text-center">
                    <div class="mb-3">
                        <div class="feature-icon bg-warning bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                            <i class="fas fa-headset fa-2x"></i>
                        </div>
                    </div>
                    <h4>24/7 Support</h4>
                    <p class="text-muted">Our dedicated support team is always here to help you with any questions or issues.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">What Our Customers Say</h2>
            <p class="lead text-muted">Real feedback from real customers</p>
        </div>
        
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="mb-3">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star text-warning"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="card-text">"Amazing platform! Found exactly what I was looking for and the download was instant. Highly recommended!"</p>
                        <div class="d-flex align-items-center">
                            <img src="https://via.placeholder.com/40x40/e5e7eb/6b7280?text=JD" alt="User" class="rounded-circle me-3">
                            <div>
                                <h6 class="mb-0">John Doe</h6>
                                <small class="text-muted">Software Developer</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="mb-3">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star text-warning"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="card-text">"Great collection of digital products. The quality is outstanding and the prices are very reasonable."</p>
                        <div class="d-flex align-items-center">
                            <img src="https://via.placeholder.com/40x40/e5e7eb/6b7280?text=SM" alt="User" class="rounded-circle me-3">
                            <div>
                                <h6 class="mb-0">Sarah Miller</h6>
                                <small class="text-muted">Graphic Designer</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="mb-3">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star text-warning"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="card-text">"Excellent customer service and fast delivery. This is my go-to platform for all digital products."</p>
                        <div class="d-flex align-items-center">
                            <img src="https://via.placeholder.com/40x40/e5e7eb/6b7280?text=MJ" alt="User" class="rounded-circle me-3">
                            <div>
                                <h6 class="mb-0">Mike Johnson</h6>
                                <small class="text-muted">Entrepreneur</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center">
                <div class="bg-primary bg-gradient text-white rounded-3 p-5">
                    <h2 class="mb-4">Ready to Get Started?</h2>
                    <p class="lead mb-4">Join thousands of satisfied customers and discover premium digital products today.</p>
                    <div class="d-flex flex-wrap gap-3 justify-content-center">
                        <a href="index.php?page=register" class="btn btn-light btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Sign Up Free
                        </a>
                        <a href="index.php?page=products" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-browse me-2"></i>Browse Products
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>

<script>
function addToCart(productId) {
    if (!<?php echo is_logged_in() ? 'true' : 'false'; ?>) {
        window.location.href = 'index.php?page=login';
        return;
    }
    
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<span class="loading-spinner"></span> Adding...';
    btn.disabled = true;
    
    fetch('api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'add',
            product_id: productId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            btn.innerHTML = '<i class="fas fa-check me-1"></i>Added!';
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-success');
            
            // Update cart count
            const cartBadge = document.querySelector('.navbar .badge');
            if (cartBadge) {
                cartBadge.textContent = data.cart_count;
            }
            
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.classList.remove('btn-success');
                btn.classList.add('btn-primary');
                btn.disabled = false;
            }, 2000);
        } else {
            btn.innerHTML = originalText;
            btn.disabled = false;
            alert(data.message || 'Failed to add to cart');
        }
    })
    .catch(error => {
        btn.innerHTML = originalText;
        btn.disabled = false;
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
}
</script>
