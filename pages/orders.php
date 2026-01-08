<?php
$page_title = 'My Orders';
require_once 'pages/header.php';

// Redirect if not logged in
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please login to view your orders';
    redirect('index.php?page=login');
}

$user_id = $_SESSION['user_id'];
$orders = get_user_orders($user_id);

// Handle order detail view
$order_detail = null;
if (isset($_GET['id'])) {
    $order_id = (int)$_GET['id'];
    $sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $order_detail = $stmt->get_result()->fetch_assoc();
    
    if ($order_detail) {
        // Get order items
        $items_sql = "SELECT oi.*, p.title, p.image FROM order_items oi 
                     JOIN products p ON oi.product_id = p.id 
                     WHERE oi.order_id = ?";
        $stmt = $conn->prepare($items_sql);
        $stmt->bind_param("i", $order_detail['id']);
        $stmt->execute();
        $order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Get downloads
        $downloads_sql = "SELECT d.*, p.title, p.file_name FROM downloads d 
                        JOIN products p ON d.product_id = p.id 
                        WHERE d.order_id = ? AND d.user_id = ?";
        $stmt = $conn->prepare($downloads_sql);
        $stmt->bind_param("ii", $order_detail['id'], $user_id);
        $stmt->execute();
        $order_downloads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="bg-light py-3">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="index.php?page=dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">My Orders</li>
        </ol>
    </div>
</nav>

<!-- Orders Section -->
<section class="py-5">
    <div class="container">
        <?php if ($order_detail): ?>
            <!-- Order Detail View -->
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Order Details</h2>
                        <a href="index.php?page=orders" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Orders
                        </a>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <h5 class="mb-0">Order #<?php echo $order_detail['order_id']; ?></h5>
                                    <small class="text-muted">Placed on <?php echo date('F j, Y, g:i A', strtotime($order_detail['created_at'])); ?></small>
                                </div>
                                <div class="col-md-6 text-md-end">
                                    <span class="badge bg-<?php echo $order_detail['status'] === 'completed' ? 'success' : ($order_detail['status'] === 'pending' ? 'warning' : 'danger'); ?> fs-6">
                                        <?php echo ucfirst($order_detail['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h6>Payment Information</h6>
                                    <p class="mb-1"><strong>Method:</strong> <?php echo ucfirst($order_detail['payment_method']); ?></p>
                                    <p class="mb-1"><strong>Status:</strong> 
                                        <span class="badge bg-<?php echo $order_detail['payment_status'] === 'completed' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($order_detail['payment_status']); ?>
                                        </span>
                                    </p>
                                    <?php if ($order_detail['payment_id']): ?>
                                        <p class="mb-1"><strong>Transaction ID:</strong> <?php echo $order_detail['payment_id']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <h6>Billing Information</h6>
                                    <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($order_detail['billing_name']); ?></p>
                                    <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($order_detail['billing_email']); ?></p>
                                    <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($order_detail['billing_phone']); ?></p>
                                </div>
                            </div>
                            
                            <h6 class="mb-3">Order Items</h6>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Price</th>
                                            <th>Quantity</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($order_items as $item): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo $item['image'] ?: 'https://via.placeholder.com/50x50/e5e7eb/6b7280?text=Product'; ?>" 
                                                             alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                                             class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                                        <div>
                                                            <h6 class="mb-0"><?php echo htmlspecialchars($item['title']); ?></h6>
                                                            <small class="text-muted">Digital Product</small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>$<?php echo number_format($item['price'], 2); ?></td>
                                                <td><?php echo $item['quantity']; ?></td>
                                                <td><strong>$<?php echo number_format($item['total'], 2); ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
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
                                    <p class="mb-1">$<?php echo number_format($order_detail['total_amount'] + $order_detail['discount_amount'], 2); ?></p>
                                    <p class="mb-1 text-success">-$<?php echo number_format($order_detail['discount_amount'], 2); ?></p>
                                    <p class="mb-1">$0.00</p>
                                    <p class="mb-1 text-success">FREE</p>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-between">
                                <h5>Total Paid:</h5>
                                <h5>$<?php echo number_format($order_detail['final_amount'], 2); ?></h5>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Downloads Section -->
                    <?php if ($order_detail['payment_status'] === 'completed' && !empty($order_downloads)): ?>
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-download me-2"></i>
                                    Downloads
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info mb-4">
                                    <h6><i class="fas fa-info-circle me-2"></i>Download Information</h6>
                                    <ul class="small mb-0">
                                        <li>Download links expire after 24 hours</li>
                                        <li>You have limited download attempts per product</li>
                                        <li>Save your files securely after download</li>
                                    </ul>
                                </div>
                                
                                <div class="row">
                                    <?php foreach ($order_downloads as $download): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="download-card border rounded p-3">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($download['title']); ?></h6>
                                                        <small class="text-muted">
                                                            File: <?php echo htmlspecialchars($download['file_name']); ?>
                                                        </small>
                                                        <br><small class="text-muted">
                                                            Downloads: <?php echo $download['download_count']; ?>/<?php echo $download['max_downloads']; ?>
                                                        </small>
                                                        <?php if ($download['expires_at']): ?>
                                                            <br><small class="text-warning">
                                                                Expires: <?php echo date('M j, Y, g:i A', strtotime($download['expires_at'])); ?>
                                                            </small>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <?php if ($download['download_count'] < $download['max_downloads'] && strtotime($download['expires_at']) > time()): ?>
                                                            <a href="download.php?token=<?php echo $download['download_token']; ?>" 
                                                               class="btn btn-primary btn-sm" 
                                                               onclick="return confirmDownload(this)">
                                                                <i class="fas fa-download me-1"></i>Download
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Unavailable</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($order_detail['payment_status'] === 'pending'): ?>
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-clock fa-3x text-warning mb-3"></i>
                                <h5>Payment Processing</h5>
                                <p class="text-muted">Download links will be available once your payment is confirmed.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- Orders List View -->
            <div class="row">
                <div class="col-12">
                    <h2 class="mb-4">My Orders</h2>
                    
                    <?php if (empty($orders)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                            <h4>No orders yet</h4>
                            <p class="text-muted mb-4">You haven't placed any orders yet. Start shopping to see your orders here.</p>
                            <a href="index.php?page=products" class="btn btn-primary btn-lg">
                                <i class="fas fa-shopping-bag me-2"></i>Browse Products
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="orders-list">
                            <?php foreach ($orders as $order): ?>
                                <div class="order-card card mb-3">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="order-icon me-3">
                                                        <i class="fas fa-receipt fa-2x text-primary"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-1">Order #<?php echo $order['order_id']; ?></h6>
                                                        <small class="text-muted">
                                                            <?php echo date('F j, Y', strtotime($order['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <span class="badge bg-<?php echo $order['status'] === 'completed' ? 'success' : ($order['status'] === 'pending' ? 'warning' : 'danger'); ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </div>
                                            <div class="col-md-2">
                                                <strong>$<?php echo number_format($order['final_amount'], 2); ?></strong>
                                            </div>
                                            <div class="col-md-2">
                                                <span class="badge bg-<?php echo $order['payment_status'] === 'completed' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($order['payment_status']); ?>
                                                </span>
                                            </div>
                                            <div class="col-md-2 text-md-end">
                                                <a href="index.php?page=orders&id=<?php echo $order['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                    View Details
                                                </a>
                                            </div>
                                        </div>
                                        
                                        <!-- Order Items Preview -->
                                        <div class="mt-3 pt-3 border-top">
                                            <small class="text-muted">Items: </small>
                                            <?php
                                            $items_sql = "SELECT p.title FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ? LIMIT 3";
                                            $stmt = $conn->prepare($items_sql);
                                            $stmt->bind_param("i", $order['id']);
                                            $stmt->execute();
                                            $preview_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                                            
                                            foreach ($preview_items as $index => $item):
                                                if ($index > 0) echo ', ';
                                                echo htmlspecialchars($item['title']);
                                            endforeach;
                                            
                                            $item_count_sql = "SELECT COUNT(*) as count FROM order_items WHERE order_id = ?";
                                            $stmt = $conn->prepare($item_count_sql);
                                            $stmt->bind_param("i", $order['id']);
                                            $stmt->execute();
                                            $count_result = $stmt->get_result()->fetch_assoc();
                                            
                                            if ($count_result['count'] > 3):
                                                echo ' and ' . ($count_result['count'] - 3) . ' more';
                                            endif;
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>

<script>
function confirmDownload(link) {
    if (confirm('Are you ready to download this file?')) {
        const originalText = link.innerHTML;
        link.innerHTML = '<span class="loading-spinner"></span> Downloading...';
        link.disabled = true;
        
        setTimeout(() => {
            link.innerHTML = originalText;
            link.disabled = false;
        }, 3000);
        
        return true;
    }
    return false;
}

// Auto-refresh for pending payments
<?php if ($order_detail && $order_detail['payment_status'] === 'pending'): ?>
setInterval(function() {
    fetch('api/check_payment.php?order_id=<?php echo $order_detail['order_id']; ?>')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'completed') {
                window.location.reload();
            }
        })
        .catch(error => console.error('Error checking payment status:', error));
}, 30000); // Check every 30 seconds
<?php endif; ?>
</script>

<style>
.order-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.order-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.order-icon {
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f0f4ff;
    border-radius: 50%;
}

.download-card {
    transition: background-color 0.3s ease;
}

.download-card:hover {
    background-color: #f8f9ff;
}

@media (max-width: 768px) {
    .order-card .row > div {
        margin-bottom: 10px;
    }
    
    .order-card .text-md-end {
        text-align: left !important;
    }
}
</style>
