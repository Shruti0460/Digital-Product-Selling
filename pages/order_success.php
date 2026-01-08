<?php
$page_title = 'Order Success';
require_once 'pages/header.php';

// Get order ID
$order_id = $_GET['order_id'] ?? '';
if (empty($order_id)) {
    redirect('index.php');
}

// Get order details
global $conn;
$sql = "SELECT o.*, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.order_id = ? AND o.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $order_id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    $_SESSION['error'] = 'Order not found';
    redirect('index.php?page=orders');
}

// Get order items
$items_sql = "SELECT oi.*, p.title, p.file_name FROM order_items oi 
             JOIN products p ON oi.product_id = p.id 
             WHERE oi.order_id = ?";
$stmt = $conn->prepare($items_sql);
$stmt->bind_param("i", $order['id']);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get download links
$downloads_sql = "SELECT d.*, p.title, p.file_name FROM downloads d 
                 JOIN products p ON d.product_id = p.id 
                 WHERE d.order_id = ? AND d.user_id = ?";
$stmt = $conn->prepare($downloads_sql);
$stmt->bind_param("ii", $order['id'], $_SESSION['user_id']);
$stmt->execute();
$downloads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!-- Success Section -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Success Message -->
                <div class="text-center mb-5">
                    <div class="success-icon mb-4">
                        <i class="fas fa-check-circle fa-5x text-success"></i>
                    </div>
                    <h1 class="mb-3">Order Successful!</h1>
                    <p class="lead text-muted">Thank you for your purchase. Your order has been confirmed.</p>
                </div>
                
                <!-- Order Details -->
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="fas fa-receipt me-2"></i>
                            Order Details
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Order ID:</strong> <?php echo $order['order_id']; ?></p>
                                <p class="mb-1"><strong>Date:</strong> <?php echo date('M j, Y, g:i A', strtotime($order['created_at'])); ?></p>
                                <p class="mb-1"><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p class="mb-1"><strong>Status:</strong> <span class="badge bg-success">Completed</span></p>
                                <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <h6 class="mb-3">Purchased Products</h6>
                        <div class="order-items">
                            <?php foreach ($items as $item): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="product-icon me-3">
                                        <i class="fas fa-box fa-2x text-primary"></i>
                                    </div>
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
                            <h5>Total Paid:</h5>
                            <h5>$<?php echo number_format($order['final_amount'], 2); ?></h5>
                        </div>
                    </div>
                </div>
                
                <!-- Download Section -->
                <?php if (!empty($downloads) && $order['payment_status'] === 'completed'): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-download me-2"></i>
                                Download Your Products
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info mb-4">
                                <h6><i class="fas fa-info-circle me-2"></i>Download Information</h6>
                                <ul class="small mb-0">
                                    <li>Download links will expire in 24 hours</li>
                                    <li>You have <?php echo $downloads[0]['max_downloads'] ?? 5; ?> download attempts per product</li>
                                    <li>Save your files securely after download</li>
                                    <li>For any issues, contact our support team</li>
                                </ul>
                            </div>
                            
                            <div class="download-links">
                                <?php foreach ($downloads as $download): ?>
                                    <div class="download-item border rounded p-3 mb-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($download['title']); ?></h6>
                                                <small class="text-muted">
                                                    File: <?php echo htmlspecialchars($download['file_name']); ?> | 
                                                    Downloads: <?php echo $download['download_count']; ?>/<?php echo $download['max_downloads']; ?>
                                                </small>
                                                <?php if ($download['expires_at']): ?>
                                                    <br><small class="text-warning">
                                                        Expires: <?php echo date('M j, Y, g:i A', strtotime($download['expires_at'])); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <a href="download.php?token=<?php echo $download['download_token']; ?>" 
                                                   class="btn btn-primary" 
                                                   onclick="return confirmDownload(this, '<?php echo htmlspecialchars($download['title']); ?>')">
                                                    <i class="fas fa-download me-2"></i>Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php elseif ($order['payment_status'] === 'pending'): ?>
                    <div class="card mb-4">
                        <div class="card-body text-center">
                            <i class="fas fa-clock fa-3x text-warning mb-3"></i>
                            <h5>Payment Processing</h5>
                            <p class="text-muted">Your payment is being processed. Download links will be available once payment is confirmed.</p>
                            <p class="text-muted">This usually takes a few minutes for card payments, or 1-2 business days for bank transfers.</p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Actions -->
                <div class="text-center">
                    <div class="btn-group-vertical btn-group-lg d-grid gap-2">
                        <a href="index.php?page=orders" class="btn btn-outline-primary">
                            <i class="fas fa-list me-2"></i>View All Orders
                        </a>
                        <a href="index.php?page=products" class="btn btn-primary">
                            <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                        </a>
                    </div>
                </div>
                
                <!-- Email Confirmation Notice -->
                <div class="alert alert-success mt-4">
                    <h6><i class="fas fa-envelope me-2"></i>Email Confirmation</h6>
                    <p class="mb-0">A confirmation email with your order details and download links has been sent to <strong><?php echo htmlspecialchars($order['email']); ?></strong></p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>

<script>
function confirmDownload(link, productName) {
    if (confirm(`Are you ready to download "${productName}"?`)) {
        // Show loading state
        const originalText = link.innerHTML;
        link.innerHTML = '<span class="loading-spinner"></span> Downloading...';
        link.disabled = true;
        
        // Proceed with download
        return true;
    }
    return false;
}

// Auto-refresh for pending payments
<?php if ($order['payment_status'] === 'pending'): ?>
setInterval(function() {
    fetch('api/check_payment.php?order_id=<?php echo $order_id; ?>')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'completed') {
                // Reload page to show download links
                window.location.reload();
            }
        })
        .catch(error => console.error('Error checking payment status:', error));
}, 30000); // Check every 30 seconds
<?php endif; ?>
</script>

<style>
.success-icon {
    animation: scaleIn 0.5s ease;
}

@keyframes scaleIn {
    from {
        transform: scale(0);
        opacity: 0;
    }
    to {
        transform: scale(1);
        opacity: 1;
    }
}

.download-item {
    transition: all 0.3s ease;
}

.download-item:hover {
    background-color: #f8f9ff;
    border-color: var(--primary-color);
}

.product-icon {
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f0f4ff;
    border-radius: 50%;
}

@media (max-width: 768px) {
    .btn-group-lg .btn {
        padding: 12px 20px;
        font-size: 1rem;
    }
}
</style>
