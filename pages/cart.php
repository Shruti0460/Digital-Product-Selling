<?php
$page_title = 'Shopping Cart';
require_once 'pages/header.php';

// Redirect if not logged in
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please login to view your cart';
    redirect('index.php?page=login');
}

$user_id = $_SESSION['user_id'];
$cart_items = get_cart_items($user_id);
$cart_total = get_cart_total($user_id);

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update':
            handleCartUpdate();
            break;
        case 'remove':
            handleCartItemRemove();
            break;
        case 'clear':
            handleCartClear();
            break;
    }
}

function handleCartUpdate() {
    global $conn, $user_id;
    
    $quantities = $_POST['quantity'] ?? [];
    $product_ids = $_POST['product_id'] ?? [];
    
    foreach ($product_ids as $index => $product_id) {
        $quantity = (int)($quantities[$index] ?? 1);
        if ($quantity > 0) {
            $sql = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iii", $quantity, $user_id, $product_id);
            $stmt->execute();
        }
    }
    
    $_SESSION['success'] = 'Cart updated successfully';
    redirect('index.php?page=cart');
}

function handleCartItemRemove() {
    global $conn, $user_id;
    
    $product_id = (int)($_POST['product_id'] ?? 0);
    if ($product_id > 0) {
        $sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        
        $_SESSION['success'] = 'Item removed from cart';
    }
    
    redirect('index.php?page=cart');
}

function handleCartClear() {
    global $user_id;
    
    clear_cart($user_id);
    $_SESSION['success'] = 'Cart cleared successfully';
    redirect('index.php?page=cart');
}
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="bg-light py-3">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item active">Shopping Cart</li>
        </ol>
    </div>
</nav>

<!-- Cart Section -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <!-- Cart Items -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">
                                <i class="fas fa-shopping-cart me-2"></i>
                                Shopping Cart
                                <span class="badge bg-primary ms-2"><?php echo count($cart_items); ?></span>
                            </h4>
                            <?php if (!empty($cart_items)): ?>
                                <form method="POST" onsubmit="return confirm('Are you sure you want to clear your cart?');">
                                    <input type="hidden" name="action" value="clear">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="fas fa-trash me-1"></i>Clear Cart
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <?php if (empty($cart_items)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                                <h4>Your cart is empty</h4>
                                <p class="text-muted mb-4">Looks like you haven't added any products yet</p>
                                <a href="index.php?page=products" class="btn btn-primary btn-lg">
                                    <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                                </a>
                            </div>
                        <?php else: ?>
                            <form method="POST" id="cart-form">
                                <input type="hidden" name="action" value="update">
                                
                                <!-- Mobile Cart Items -->
                                <div class="d-lg-none">
                                    <?php foreach ($cart_items as $item): ?>
                                        <div class="cart-item-mobile border-bottom pb-3 mb-3">
                                            <div class="d-flex">
                                                <img src="<?php echo $item['image'] ?: 'https://via.placeholder.com/80x80/e5e7eb/6b7280?text=Product'; ?>" 
                                                     alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                                     class="rounded me-3" style="width: 80px; height: 80px; object-fit: cover;">
                                                
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['title']); ?></h6>
                                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($item['category']); ?></p>
                                                    
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div class="quantity-control">
                                                            <input type="hidden" name="product_id[]" value="<?php echo $item['product_id']; ?>">
                                                            <div class="input-group input-group-sm" style="width: 120px;">
                                                                <button type="button" class="btn btn-outline-secondary" onclick="updateQuantity(this, -1)">
                                                                    <i class="fas fa-minus"></i>
                                                                </button>
                                                                <input type="number" name="quantity[]" value="<?php echo $item['quantity']; ?>" 
                                                                       min="1" max="99" class="form-control text-center" readonly>
                                                                <button type="button" class="btn btn-outline-secondary" onclick="updateQuantity(this, 1)">
                                                                    <i class="fas fa-plus"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="text-end">
                                                            <div class="fw-bold">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                                                            <small class="text-muted">$<?php echo number_format($item['price'], 2); ?> each</small>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mt-2">
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="remove">
                                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                            <button type="submit" class="btn btn-link text-danger p-0 btn-sm">
                                                                <i class="fas fa-trash me-1"></i>Remove
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <!-- Desktop Cart Items -->
                                <div class="table-responsive d-none d-lg-block">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Price</th>
                                                <th>Quantity</th>
                                                <th>Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($cart_items as $item): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="<?php echo $item['image'] ?: 'https://via.placeholder.com/60x60/e5e7eb/6b7280?text=Product'; ?>" 
                                                                 alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                                                 class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;">
                                                            <div>
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($item['title']); ?></h6>
                                                                <small class="text-muted"><?php echo htmlspecialchars($item['category']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                                    <td>
                                                        <input type="hidden" name="product_id[]" value="<?php echo $item['product_id']; ?>">
                                                        <div class="quantity-control">
                                                            <div class="input-group input-group-sm" style="width: 120px;">
                                                                <button type="button" class="btn btn-outline-secondary" onclick="updateQuantity(this, -1)">
                                                                    <i class="fas fa-minus"></i>
                                                                </button>
                                                                <input type="number" name="quantity[]" value="<?php echo $item['quantity']; ?>" 
                                                                       min="1" max="99" class="form-control text-center">
                                                                <button type="button" class="btn btn-outline-secondary" onclick="updateQuantity(this, 1)">
                                                                    <i class="fas fa-plus"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="fw-bold">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                                    <td>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="remove">
                                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                            <button type="submit" class="btn btn-link text-danger p-0">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Update Cart Button -->
                                <div class="text-end mt-3">
                                    <button type="submit" class="btn btn-outline-primary">
                                        <i class="fas fa-sync me-2"></i>Update Cart
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Cart Summary -->
            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 80px;">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="fas fa-receipt me-2"></i>
                            Order Summary
                        </h5>
                    </div>
                    
                    <div class="card-body">
                        <?php if (empty($cart_items)): ?>
                            <div class="text-center text-muted">
                                <p>Add items to your cart to see summary</p>
                            </div>
                        <?php else: ?>
                            <!-- Subtotal -->
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span>$<?php echo number_format($cart_total, 2); ?></span>
                            </div>
                            
                            <!-- Tax (if applicable) -->
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tax:</span>
                                <span>$0.00</span>
                            </div>
                            
                            <!-- Shipping -->
                            <div class="d-flex justify-content-between mb-2">
                                <span>Shipping:</span>
                                <span class="text-success">FREE</span>
                            </div>
                            
                            <hr>
                            
                            <!-- Total -->
                            <div class="d-flex justify-content-between mb-3">
                                <h5>Total:</h5>
                                <h5>$<?php echo number_format($cart_total, 2); ?></h5>
                            </div>
                            
                            <!-- Coupon Code -->
                            <div class="mb-3">
                                <label class="form-label small">Coupon Code</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control" placeholder="Enter coupon" id="coupon-code">
                                    <button class="btn btn-outline-secondary" type="button" onclick="applyCoupon()">Apply</button>
                                </div>
                            </div>
                            
                            <!-- Checkout Button -->
                            <a href="index.php?page=checkout" class="btn btn-primary btn-lg w-100 mb-2">
                                <i class="fas fa-credit-card me-2"></i>Proceed to Checkout
                            </a>
                            
                            <!-- Continue Shopping -->
                            <a href="index.php?page=products" class="btn btn-outline-primary w-100">
                                <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                            </a>
                            
                            <!-- Security Info -->
                            <div class="mt-3">
                                <div class="text-center">
                                    <small class="text-muted">
                                        <i class="fas fa-shield-alt text-success me-1"></i>
                                        Secure checkout • SSL encrypted
                                    </small>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Help Section -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-question-circle me-2"></i>Need Help?</h6>
                        <ul class="small mb-0">
                            <li><a href="index.php?page=faq" class="text-decoration-none">View FAQ</a></li>
                            <li><a href="index.php?page=contact" class="text-decoration-none">Contact Support</a></li>
                            <li><a href="#" class="text-decoration-none">Shipping Info</a></li>
                            <li><a href="#" class="text-decoration-none">Return Policy</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>

<script>
// Quantity update
function updateQuantity(button, change) {
    const input = button.parentElement.querySelector('input[type="number"]');
    const currentValue = parseInt(input.value);
    const newValue = Math.max(1, Math.min(99, currentValue + change));
    input.value = newValue;
    
    // Auto-submit after a short delay
    clearTimeout(window.quantityTimeout);
    window.quantityTimeout = setTimeout(() => {
        document.getElementById('cart-form').submit();
    }, 1000);
}

// Apply coupon (placeholder)
function applyCoupon() {
    const couponCode = document.getElementById('coupon-code').value.trim();
    if (couponCode) {
        // Placeholder for coupon functionality
        alert('Coupon functionality will be implemented soon!');
    }
}

// Auto-submit on quantity change
document.querySelectorAll('input[name="quantity[]"]').forEach(input => {
    input.addEventListener('change', function() {
        clearTimeout(window.quantityTimeout);
        window.quantityTimeout = setTimeout(() => {
            document.getElementById('cart-form').submit();
        }, 1000);
    });
});
</script>

<style>
.quantity-control .input-group {
    border-radius: 0.375rem;
    overflow: hidden;
}

.quantity-control .btn {
    border-radius: 0;
}

.quantity-control .form-control {
    border-radius: 0;
    text-align: center;
}

.cart-item-mobile {
    background: #f8f9fa;
    border-radius: 0.5rem;
    padding: 1rem;
}

@media (max-width: 768px) {
    .sticky-top {
        position: relative;
        top: 0 !important;
    }
}
</style>
