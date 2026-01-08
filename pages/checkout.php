<?php
$page_title = 'Checkout';
require_once 'pages/header.php';

// Redirect if not logged in
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please login to proceed with checkout';
    redirect('index.php?page=login');
}

$user_id = $_SESSION['user_id'];
$cart_items = get_cart_items($user_id);
$cart_total = get_cart_total($user_id);

// Redirect if cart is empty
if (empty($cart_items)) {
    $_SESSION['error'] = 'Your cart is empty';
    redirect('index.php?page=cart');
}

// Get user information
$user = get_user_by_id($user_id);

// Handle checkout process
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'process_payment') {
        handlePaymentProcess();
    }
}

function handlePaymentProcess() {
    global $conn, $user_id, $cart_total;
    
    // Get form data
    $payment_method = $_POST['payment_method'] ?? '';
    $billing_name = clean_input($_POST['billing_name'] ?? '');
    $billing_email = clean_input($_POST['billing_email'] ?? '');
    $billing_phone = clean_input($_POST['billing_phone'] ?? '');
    $billing_address = clean_input($_POST['billing_address'] ?? '');
    $billing_city = clean_input($_POST['billing_city'] ?? '');
    $billing_state = clean_input($_POST['billing_state'] ?? '');
    $billing_zip = clean_input($_POST['billing_zip'] ?? '');
    $billing_country = clean_input($_POST['billing_country'] ?? '');
    $coupon_code = clean_input($_POST['coupon_code'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($payment_method)) {
        $errors[] = "Please select a payment method";
    }
    
    if (empty($billing_name) || empty($billing_email) || empty($billing_phone)) {
        $errors[] = "Please fill in all required billing information";
    }
    
    if (!filter_var($billing_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode('<br>', $errors);
        return;
    }
    
    // Calculate final amount
    $final_amount = $cart_total;
    $discount_amount = 0;
    $coupon_id = null;
    
    // Apply coupon if provided
    if (!empty($coupon_code)) {
        $coupon = validate_coupon($coupon_code, $user_id);
        if ($coupon) {
            if ($coupon['type'] === 'fixed') {
                $discount_amount = min($coupon['value'], $final_amount);
            } else {
                $discount_amount = ($final_amount * $coupon['value']) / 100;
            }
            $final_amount -= $discount_amount;
            $coupon_id = $coupon['id'];
        }
    }
    
    // Create order
    $order_id = create_order($user_id, $final_amount, $payment_method);
    
    if ($order_id) {
        // Get order database ID
        $order_sql = "SELECT id FROM orders WHERE order_id = ?";
        $stmt = $conn->prepare($order_sql);
        $stmt->bind_param("s", $order_id);
        $stmt->execute();
        $order_result = $stmt->get_result()->fetch_assoc();
        $order_db_id = $order_result['id'];
        
        // Apply coupon usage
        if ($coupon_id) {
            apply_coupon($coupon_id, $user_id, $order_db_id);
        }
        
        // Update billing information
        $billing_sql = "UPDATE orders SET 
            billing_name = ?, billing_email = ?, billing_phone = ?,
            billing_address = ?, billing_city = ?, billing_state = ?,
            billing_zip = ?, billing_country = ?, discount_amount = ?
            WHERE id = ?";
        
        $stmt = $conn->prepare($billing_sql);
        $stmt->bind_param("ssssssssdi", 
            $billing_name, $billing_email, $billing_phone,
            $billing_address, $billing_city, $billing_state,
            $billing_zip, $billing_country, $discount_amount, $order_db_id
        );
        $stmt->execute();
        
        // Log activity
        log_activity($user_id, 'order_created', "Order created: $order_id");
        
        // Redirect to payment processing
        $_SESSION['order_id'] = $order_id;
        redirect('index.php?page=payment&method=' . $payment_method);
    } else {
        $_SESSION['error'] = "Failed to create order. Please try again.";
    }
}
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="bg-light py-3">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="index.php?page=cart">Cart</a></li>
            <li class="breadcrumb-item active">Checkout</li>
        </ol>
    </div>
</nav>

<!-- Checkout Section -->
<section class="py-5">
    <div class="container">
        <!-- Checkout Progress -->
        <div class="checkout-progress mb-5">
            <div class="row">
                <div class="col-4">
                    <div class="progress-step completed">
                        <div class="step-number">1</div>
                        <div class="step-title">Cart</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="progress-step active">
                        <div class="step-number">2</div>
                        <div class="step-title">Checkout</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="progress-step">
                        <div class="step-number">3</div>
                        <div class="step-title">Payment</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Billing Information -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="fas fa-user me-2"></i>
                            Billing Information
                        </h5>
                    </div>
                    
                    <div class="card-body">
                        <form method="POST" id="checkout-form">
                            <input type="hidden" name="action" value="process_payment">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="billing_name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="billing_name" name="billing_name" 
                                           value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="billing_email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="billing_email" name="billing_email" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="billing_phone" class="form-label">Phone Number *</label>
                                    <input type="tel" class="form-control" id="billing_phone" name="billing_phone" 
                                           placeholder="+1 (555) 123-4567" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="billing_country" class="form-label">Country *</label>
                                    <select class="form-select" id="billing_country" name="billing_country" required>
                                        <option value="">Select Country</option>
                                        <option value="US" selected>United States</option>
                                        <option value="CA">Canada</option>
                                        <option value="UK">United Kingdom</option>
                                        <option value="AU">Australia</option>
                                        <option value="IN">India</option>
                                        <!-- Add more countries as needed -->
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="billing_address" class="form-label">Street Address *</label>
                                <input type="text" class="form-control" id="billing_address" name="billing_address" 
                                       placeholder="123 Main Street" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="billing_city" class="form-label">City *</label>
                                    <input type="text" class="form-control" id="billing_city" name="billing_city" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="billing_state" class="form-label">State/Province *</label>
                                    <input type="text" class="form-control" id="billing_state" name="billing_state" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="billing_zip" class="form-label">ZIP/Postal Code *</label>
                                    <input type="text" class="form-control" id="billing_zip" name="billing_zip" required>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Payment Method -->
                            <h6 class="mb-3">Payment Method</h6>
                            
                            <div class="payment-methods">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="payment_method" id="razorpay" value="razorpay" checked>
                                    <label class="form-check-label d-flex align-items-center" for="razorpay">
                                        <img src="https://razorpay.com/assets/razorpay-logo.svg" alt="Razorpay" height="20" class="me-2">
                                        <span>Razorpay (Credit/Debit Cards, UPI, Net Banking)</span>
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="payment_method" id="stripe" value="stripe">
                                    <label class="form-check-label d-flex align-items-center" for="stripe">
                                        <img src="https://img.icons8.com/color/48/000000/stripe.png" alt="Stripe" height="20" class="me-2">
                                        <span>Stripe (International Cards)</span>
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal">
                                    <label class="form-check-label d-flex align-items-center" for="paypal">
                                        <img src="https://img.icons8.com/color/48/000000/paypal.png" alt="PayPal" height="20" class="me-2">
                                        <span>PayPal</span>
                                    </label>
                                </div>
                                
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="bank_transfer" value="bank_transfer">
                                    <label class="form-check-label" for="bank_transfer">
                                        <i class="fas fa-university me-2"></i>
                                        <span>Direct Bank Transfer</span>
                                    </label>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Coupon Code -->
                            <div class="coupon-section">
                                <h6 class="mb-3">Coupon Code</h6>
                                <div class="input-group">
                                    <input type="text" class="form-control" name="coupon_code" id="coupon_code" 
                                           placeholder="Enter coupon code">
                                    <button type="button" class="btn btn-outline-secondary" onclick="validateCouponCode()">
                                        Apply
                                    </button>
                                </div>
                                <div id="coupon-message" class="mt-2"></div>
                            </div>
                            
                            <!-- Terms and Conditions -->
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" class="text-decoration-none">Terms of Service</a> and 
                                    <a href="#" class="text-decoration-none">Privacy Policy</a>
                                </label>
                            </div>
                            
                            <!-- Submit Button -->
                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary btn-lg w-100" id="submit-btn">
                                    <i class="fas fa-lock me-2"></i>
                                    Proceed to Payment
                                </button>
                                
                                <div class="text-center mt-2">
                                    <small class="text-muted">
                                        <i class="fas fa-shield-alt me-1"></i>
                                        Your payment information is secure and encrypted
                                    </small>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Order Summary -->
            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 80px;">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="fas fa-receipt me-2"></i>
                            Order Summary
                        </h5>
                    </div>
                    
                    <div class="card-body">
                        <!-- Cart Items -->
                        <div class="order-items mb-3">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 small"><?php echo htmlspecialchars($item['title']); ?></h6>
                                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?> × $<?php echo number_format($item['price'], 2); ?></small>
                                    </div>
                                    <span class="fw-bold">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <hr>
                        
                        <!-- Price Breakdown -->
                        <div class="price-breakdown">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span id="subtotal">$<?php echo number_format($cart_total, 2); ?></span>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span>Discount:</span>
                                <span id="discount" class="text-success">-$0.00</span>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tax:</span>
                                <span>$0.00</span>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span>Shipping:</span>
                                <span class="text-success">FREE</span>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-between">
                                <h5>Total:</h5>
                                <h5 id="total-amount">$<?php echo number_format($cart_total, 2); ?></h5>
                            </div>
                        </div>
                        
                        <!-- Security Badges -->
                        <div class="security-badges mt-3">
                            <div class="text-center">
                                <img src="https://img.icons8.com/color/48/000000/ssl.png" alt="SSL Secure" height="30" class="me-2">
                                <img src="https://img.icons8.com/color/48/000000/visa.png" alt="Visa" height="30" class="me-2">
                                <img src="https://img.icons8.com/color/48/000000/mastercard.png" alt="Mastercard" height="30" class="me-2">
                                <img src="https://img.icons8.com/color/48/000000/american-express.png" alt="Amex" height="30">
                            </div>
                            <div class="text-center mt-2">
                                <small class="text-muted">
                                    <i class="fas fa-lock me-1"></i>
                                    256-bit SSL encryption
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>

<script>
let discountAmount = 0;

// Validate coupon code
async function validateCouponCode() {
    const couponCode = document.getElementById('coupon-code').value.trim();
    const messageDiv = document.getElementById('coupon-message');
    
    if (!couponCode) {
        messageDiv.innerHTML = '<small class="text-muted">Please enter a coupon code</small>';
        return;
    }
    
    try {
        const response = await fetch('api/coupon.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'validate',
                code: couponCode
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            messageDiv.innerHTML = `<small class="text-success"><i class="fas fa-check me-1"></i>${data.message}</small>`;
            applyDiscount(data.discount);
        } else {
            messageDiv.innerHTML = `<small class="text-danger"><i class="fas fa-times me-1"></i>${data.message}</small>`;
            removeDiscount();
        }
    } catch (error) {
        console.error('Error validating coupon:', error);
        messageDiv.innerHTML = '<small class="text-danger">Error validating coupon</small>';
    }
}

// Apply discount
function applyDiscount(discount) {
    discountAmount = discount;
    const subtotal = parseFloat('<?php echo $cart_total; ?>');
    const discountElement = document.getElementById('discount');
    const totalElement = document.getElementById('total-amount');
    
    discountElement.textContent = `-$${discount.toFixed(2)}`;
    totalElement.textContent = `$${(subtotal - discount).toFixed(2)}`;
}

// Remove discount
function removeDiscount() {
    discountAmount = 0;
    const subtotal = parseFloat('<?php echo $cart_total; ?>');
    const discountElement = document.getElementById('discount');
    const totalElement = document.getElementById('total-amount');
    
    discountElement.textContent = '-$0.00';
    totalElement.textContent = `$${subtotal.toFixed(2)}`;
}

// Form submission
document.getElementById('checkout-form').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submit-btn');
    const termsCheckbox = document.getElementById('terms');
    
    if (!termsCheckbox.checked) {
        e.preventDefault();
        alert('Please agree to the Terms of Service and Privacy Policy');
        return;
    }
    
    // Show loading state
    submitBtn.innerHTML = '<span class="loading-spinner"></span> Processing...';
    submitBtn.disabled = true;
});

// Phone number formatting
document.getElementById('billing_phone').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value.length > 0) {
        if (value.length <= 3) {
            value = value;
        } else if (value.length <= 6) {
            value = `(${value.slice(0, 3)}) ${value.slice(3)}`;
        } else {
            value = `(${value.slice(0, 3)}) ${value.slice(3, 6)}-${value.slice(6, 10)}`;
        }
    }
    e.target.value = value;
});
</script>

<style>
.checkout-progress {
    position: relative;
}

.checkout-progress .row {
    position: relative;
}

.checkout-progress .row::before {
    content: '';
    position: absolute;
    top: 20px;
    left: 8.33%;
    right: 8.33%;
    height: 2px;
    background: #e5e7eb;
    z-index: 0;
}

.progress-step {
    text-align: center;
    position: relative;
    z-index: 1;
}

.progress-step .step-number {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #e5e7eb;
    color: #6b7280;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-bottom: 8px;
}

.progress-step.completed .step-number {
    background: var(--success-color);
    color: white;
}

.progress-step.active .step-number {
    background: var(--primary-color);
    color: white;
}

.progress-step .step-title {
    font-size: 0.9rem;
    color: #6b7280;
}

.progress-step.active .step-title {
    color: var(--primary-color);
    font-weight: 600;
}

.progress-step.completed .step-title {
    color: var(--success-color);
}

.payment-methods .form-check {
    padding: 12px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    margin-bottom: 8px;
}

.payment-methods .form-check:hover {
    border-color: var(--primary-color);
    background: #f8f9ff;
}

.payment-methods .form-check-input:checked + .form-check-label {
    color: var(--primary-color);
}

.order-items {
    max-height: 200px;
    overflow-y: auto;
}

@media (max-width: 768px) {
    .checkout-progress .row::before {
        left: 5%;
        right: 5%;
    }
    
    .progress-step .step-title {
        font-size: 0.8rem;
    }
}
</style>
