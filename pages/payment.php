<?php
$page_title = 'Payment';
require_once 'pages/header.php';

// Redirect if not logged in
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please login to continue';
    redirect('index.php?page=login');
}

// Check if order exists
$order_id = $_SESSION['order_id'] ?? '';
if (empty($order_id)) {
    $_SESSION['error'] = 'No order found';
    redirect('index.php?page=cart');
}

// Get order details
global $conn;
$sql = "SELECT * FROM orders WHERE order_id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $order_id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    $_SESSION['error'] = 'Order not found';
    redirect('index.php?page=cart');
}

// Get payment method
$payment_method = $_GET['method'] ?? $order['payment_method'];

// Handle payment completion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handlePaymentCompletion();
}

function handlePaymentCompletion() {
    global $conn, $order;
    
    $payment_id = $_POST['payment_id'] ?? '';
    $payment_status = $_POST['payment_status'] ?? 'completed';
    
    // Update order
    $sql = "UPDATE orders SET payment_id = ?, payment_status = ?, status = 'completed' WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $payment_id, $payment_status, $order['id']);
    
    if ($stmt->execute()) {
        // Create download links
        createDownloadLinks($order['id']);
        
        // Log activity
        log_activity($_SESSION['user_id'], 'payment_completed', "Payment completed for order: $order[order_id]");
        
        // Clear session
        unset($_SESSION['order_id']);
        
        // Redirect to success page
        redirect('index.php?page=order_success&order_id=' . $order['order_id']);
    } else {
        $_SESSION['error'] = 'Failed to process payment';
    }
}

function createDownloadLinks($order_id) {
    global $conn;
    
    // Get order items
    $sql = "SELECT oi.*, p.file_name, p.download_limit FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    foreach ($items as $item) {
        $download_token = generate_token(32);
        $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        $sql = "INSERT INTO downloads (order_id, user_id, product_id, download_token, max_downloads, expires_at) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisssi", $order_id, $_SESSION['user_id'], $item['product_id'], 
                         $download_token, $item['download_limit'], $expires_at);
        $stmt->execute();
    }
}
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="bg-light py-3">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="index.php?page=cart">Cart</a></li>
            <li class="breadcrumb-item"><a href="index.php?page=checkout">Checkout</a></li>
            <li class="breadcrumb-item active">Payment</li>
        </ol>
    </div>
</nav>

<!-- Payment Section -->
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
                    <div class="progress-step completed">
                        <div class="step-number">2</div>
                        <div class="step-title">Checkout</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="progress-step active">
                        <div class="step-number">3</div>
                        <div class="step-title">Payment</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Order Summary -->
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="fas fa-receipt me-2"></i>
                            Order Summary
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Order ID:</strong> <?php echo $order['order_id']; ?></p>
                                <p class="mb-1"><strong>Date:</strong> <?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p class="mb-1"><strong>Payment Method:</strong> <?php echo ucfirst($payment_method); ?></p>
                                <p class="mb-1"><strong>Status:</strong> <span class="badge bg-warning">Pending Payment</span></p>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="order-items">
                            <?php
                            $items_sql = "SELECT oi.*, p.title, p.image FROM order_items oi 
                                         JOIN products p ON oi.product_id = p.id 
                                         WHERE oi.order_id = ?";
                            $stmt = $conn->prepare($items_sql);
                            $stmt->bind_param("i", $order['id']);
                            $stmt->execute();
                            $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                            
                            foreach ($items as $item):
                            ?>
                                <div class="d-flex align-items-center mb-3">
                                    <img src="<?php echo $item['image'] ?: 'https://via.placeholder.com/60x60/e5e7eb/6b7280?text=Product'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                         class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($item['title']); ?></h6>
                                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?> × $<?php echo number_format($item['price'], 2); ?></small>
                                    </div>
                                    <div class="text-end">
                                        <strong>$<?php echo number_format($item['total'], 2); ?></strong>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1">Subtotal:</p>
                                <p class="mb-1">Discount:</p>
                                <p class="mb-1">Tax:</p>
                                <p class="mb-1">Shipping:</p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p class="mb-1">$<?php echo number_format($order['total_amount'] + $order['discount_amount'], 2); ?></p>
                                <p class="mb-1 text-success">-$<?php echo number_format($order['discount_amount'], 2); ?></p>
                                <p class="mb-1">$0.00</p>
                                <p class="mb-1 text-success">FREE</p>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between">
                            <h5>Total:</h5>
                            <h5>$<?php echo number_format($order['final_amount'], 2); ?></h5>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Gateway -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="fas fa-credit-card me-2"></i>
                            Complete Payment
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($payment_method === 'razorpay'): ?>
                            <!-- Razorpay Payment -->
                            <div class="text-center mb-4">
                                <img src="https://razorpay.com/assets/razorpay-logo.svg" alt="Razorpay" height="40">
                                <p class="text-muted mt-2">Pay securely with Razorpay</p>
                            </div>
                            
                            <div id="razorpay-payment-form">
                                <button id="rzp-button" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-lock me-2"></i>
                                    Pay $<?php echo number_format($order['final_amount'], 2); ?> with Razorpay
                                </button>
                            </div>
                            
                        <?php elseif ($payment_method === 'stripe'): ?>
                            <!-- Stripe Payment -->
                            <div class="text-center mb-4">
                                <img src="https://img.icons8.com/color/96/000000/stripe.png" alt="Stripe" height="40">
                                <p class="text-muted mt-2">Pay securely with Stripe</p>
                            </div>
                            
                            <form id="stripe-payment-form">
                                <div class="mb-3">
                                    <label for="card-element" class="form-label">Card Information</label>
                                    <div id="card-element" class="form-control p-3">
                                        <!-- Stripe Elements will be inserted here -->
                                    </div>
                                    <div id="card-errors" class="text-danger small mt-1"></div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-lock me-2"></i>
                                    Pay $<?php echo number_format($order['final_amount'], 2); ?>
                                </button>
                            </form>
                            
                        <?php elseif ($payment_method === 'paypal'): ?>
                            <!-- PayPal Payment -->
                            <div class="text-center mb-4">
                                <img src="https://img.icons8.com/color/96/000000/paypal.png" alt="PayPal" height="40">
                                <p class="text-muted mt-2">Pay securely with PayPal</p>
                            </div>
                            
                            <div id="paypal-button-container">
                                <!-- PayPal button will be rendered here -->
                            </div>
                            
                        <?php elseif ($payment_method === 'bank_transfer'): ?>
                            <!-- Bank Transfer Instructions -->
                            <div class="bank-transfer-info">
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-university me-2"></i>Bank Transfer Details</h6>
                                    <p class="mb-2">Please transfer the amount to the following bank account:</p>
                                    
                                    <div class="bg-light p-3 rounded mb-3">
                                        <p class="mb-1"><strong>Account Name:</strong> Digital Product Store</p>
                                        <p class="mb-1"><strong>Account Number:</strong> 1234567890</p>
                                        <p class="mb-1"><strong>Bank Name:</strong> Example Bank</p>
                                        <p class="mb-1"><strong>Routing Number:</strong> 987654321</p>
                                        <p class="mb-0"><strong>Amount:</strong> $<?php echo number_format($order['final_amount'], 2); ?></p>
                                    </div>
                                    
                                    <p class="mb-2"><strong>Important:</strong></p>
                                    <ul class="small mb-0">
                                        <li>Include your Order ID: <strong><?php echo $order['order_id']; ?></strong></li>
                                        <li>Payment confirmation may take 1-2 business days</li>
                                        <li>You will receive download links after payment confirmation</li>
                                    </ul>
                                </div>
                                
                                <div class="text-center">
                                    <button onclick="confirmBankTransfer()" class="btn btn-success btn-lg">
                                        <i class="fas fa-check me-2"></i>
                                        I've Initiated the Transfer
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Security Notice -->
                        <div class="text-center mt-4">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt me-1"></i>
                                Your payment is secure and encrypted
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>

<script>
<?php if ($payment_method === 'razorpay'): ?>
// Razorpay Integration
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('rzp-button').onclick = function(e) {
        e.preventDefault();
        
        const options = {
            key: '<?php echo RAZORPAY_KEY_ID; ?>', // Enter your Razorpay Key ID
            amount: <?php echo $order['final_amount'] * 100; ?>, // Amount in paise
            currency: 'USD',
            name: '<?php echo SITE_NAME; ?>',
            description: 'Order #<?php echo $order['order_id']; ?>',
            image: '<?php echo SITE_URL; ?>assets/images/logo.png',
            order_id: '', // Generate order_id from server
            handler: function(response) {
                // Handle successful payment
                completePayment(response.razorpay_payment_id, 'completed');
            },
            prefill: {
                name: '<?php echo $order['billing_name']; ?>',
                email: '<?php echo $order['billing_email']; ?>',
                contact: '<?php echo $order['billing_phone']; ?>'
            },
            notes: {
                order_id: '<?php echo $order['order_id']; ?>'
            },
            theme: {
                color: '#4f46e5'
            }
        };
        
        const rzp = new Razorpay(options);
        rzp.open();
    };
});

<?php elseif ($payment_method === 'stripe'): ?>
// Stripe Integration (placeholder)
document.getElementById('stripe-payment-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Placeholder for Stripe payment processing
    alert('Stripe integration will be implemented with proper API keys');
});

<?php elseif ($payment_method === 'paypal'): ?>
// PayPal Integration (placeholder)
document.addEventListener('DOMContentLoaded', function() {
    paypal.Buttons({
        createOrder: function(data, actions) {
            return actions.order.create({
                purchase_units: [{
                    amount: {
                        value: '<?php echo $order['final_amount']; ?>'
                    }
                }]
            });
        },
        onApprove: function(data, actions) {
            return actions.order.capture().then(function(details) {
                completePayment(details.id, 'completed');
            });
        }
    }).render('#paypal-button-container');
});

<?php endif; ?>

// Complete payment function
function completePayment(paymentId, status) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="payment_id" value="${paymentId}">
        <input type="hidden" name="payment_status" value="${status}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// Bank transfer confirmation
function confirmBankTransfer() {
    if (confirm('Have you initiated the bank transfer? We will verify your payment and send download links within 1-2 business days.')) {
        completePayment('BANK_TRANSFER_' + Date.now(), 'pending');
    }
}
</script>

<style>
#card-element {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 12px;
}

#paypal-button-container {
    min-height: 50px;
}

.bank-transfer-info .alert {
    border-left: 4px solid var(--info-color);
}
</style>
