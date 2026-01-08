<?php
$page_title = 'Dashboard';
require_once 'pages/header.php';

// Redirect if not logged in
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please login to access your dashboard';
    redirect('index.php?page=login');
}

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

// Get user statistics
$orders = get_user_orders($user_id);
$total_orders = count($orders);
$total_spent = 0;

foreach ($orders as $order) {
    if ($order['payment_status'] === 'completed') {
        $total_spent += $order['final_amount'];
    }
}

// Get recent orders (last 5)
$recent_orders = array_slice($orders, 0, 5);

// Get download links
$downloads_sql = "SELECT d.*, p.title, p.file_name, o.order_id, o.created_at as order_date 
                  FROM downloads d 
                  JOIN products p ON d.product_id = p.id 
                  JOIN orders o ON d.order_id = o.id 
                  WHERE d.user_id = ? AND d.expires_at > NOW() 
                  ORDER BY d.created_at DESC 
                  LIMIT 5";
$stmt = $conn->prepare($downloads_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$available_downloads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!-- Dashboard Section -->
<section class="py-5">
    <div class="container">
        <!-- Welcome Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="welcome-card bg-primary bg-gradient text-white rounded-3 p-4">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="mb-2">Welcome back, <?php echo htmlspecialchars($user['name']); ?>!</h1>
                            <p class="mb-0">Manage your orders, downloads, and account settings from your dashboard.</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="user-avatar mb-3 mb-md-0">
                                <div class="avatar-circle bg-white text-primary d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 80px; height: 80px; font-size: 2rem; font-weight: bold;">
                                    <?php echo strtoupper(substr($user['name'], 0, 2)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stats-card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-primary bg-gradient text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div>
                                <h3 class="mb-0"><?php echo $total_orders; ?></h3>
                                <p class="text-muted mb-0">Total Orders</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stats-card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-success bg-gradient text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <div>
                                <h3 class="mb-0">$<?php echo number_format($total_spent, 0); ?></h3>
                                <p class="text-muted mb-0">Total Spent</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stats-card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-info bg-gradient text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                <i class="fas fa-download"></i>
                            </div>
                            <div>
                                <h3 class="mb-0"><?php echo count($available_downloads); ?></h3>
                                <p class="text-muted mb-0">Available Downloads</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card stats-card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-warning bg-gradient text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <div>
                                <h3 class="mb-0"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></h3>
                                <p class="text-muted mb-0">Member Since</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Recent Orders -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-receipt me-2"></i>
                            Recent Orders
                        </h5>
                        <a href="index.php?page=orders" class="btn btn-outline-primary btn-sm">
                            View All
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_orders)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                <h6>No orders yet</h6>
                                <p class="text-muted mb-3">Start shopping to see your orders here</p>
                                <a href="index.php?page=products" class="btn btn-primary">
                                    <i class="fas fa-shopping-bag me-2"></i>Browse Products
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="order-list">
                                <?php foreach ($recent_orders as $order): ?>
                                    <div class="order-item border-bottom pb-3 mb-3">
                                        <div class="row align-items-center">
                                            <div class="col-md-4">
                                                <h6 class="mb-1">Order #<?php echo $order['order_id']; ?></h6>
                                                <small class="text-muted"><?php echo date('M j, Y, g:i A', strtotime($order['created_at'])); ?></small>
                                            </div>
                                            <div class="col-md-3">
                                                <span class="badge bg-<?php echo $order['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </div>
                                            <div class="col-md-2">
                                                <strong>$<?php echo number_format($order['final_amount'], 2); ?></strong>
                                            </div>
                                            <div class="col-md-3 text-md-end">
                                                <a href="index.php?page=order_detail&id=<?php echo $order['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                    View Details
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions & Downloads -->
            <div class="col-lg-4">
                <!-- Quick Actions -->
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>
                            Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="index.php?page=products" class="btn btn-outline-primary">
                                <i class="fas fa-shopping-bag me-2"></i>Browse Products
                            </a>
                            <a href="index.php?page=cart" class="btn btn-outline-primary">
                                <i class="fas fa-shopping-cart me-2"></i>View Cart
                            </a>
                            <a href="index.php?page=orders" class="btn btn-outline-primary">
                                <i class="fas fa-list me-2"></i>All Orders
                            </a>
                            <a href="index.php?page=profile" class="btn btn-outline-primary">
                                <i class="fas fa-user me-2"></i>Edit Profile
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Available Downloads -->
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-download me-2"></i>
                            Available Downloads
                        </h5>
                        <?php if (count($available_downloads) > 0): ?>
                            <span class="badge bg-primary"><?php echo count($available_downloads); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (empty($available_downloads)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-download fa-2x text-muted mb-2"></i>
                                <p class="text-muted small mb-0">No downloads available</p>
                            </div>
                        <?php else: ?>
                            <div class="download-list">
                                <?php foreach ($available_downloads as $download): ?>
                                    <div class="download-item mb-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1 small"><?php echo htmlspecialchars($download['title']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo $download['download_count']; ?>/<?php echo $download['max_downloads']; ?> downloads
                                                </small>
                                                <?php if ($download['expires_at']): ?>
                                                    <br><small class="text-warning">
                                                        Expires: <?php echo date('M j, Y', strtotime($download['expires_at'])); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                            <a href="download.php?token=<?php echo $download['download_token']; ?>" 
                                               class="btn btn-primary btn-sm" 
                                               onclick="return confirmDownload(this)">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Account Information -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="fas fa-user me-2"></i>
                            Account Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                                <p class="mb-2"><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                                <p class="mb-2"><strong>Account Type:</strong> 
                                    <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'primary'; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Member Since:</strong> <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                                <p class="mb-2"><strong>Account Status:</strong> 
                                    <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </p>
                                <p class="mb-2"><strong>Email Verified:</strong> 
                                    <span class="badge bg-<?php echo $user['email_verified'] ? 'success' : 'warning'; ?>">
                                        <?php echo $user['email_verified'] ? 'Yes' : 'No'; ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                        <div class="mt-3">
                            <a href="index.php?page=profile" class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i>Edit Profile
                            </a>
                            <a href="auth.php?action=logout" class="btn btn-outline-danger ms-2">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>

<script>
function confirmDownload(link) {
    if (confirm('Are you ready to download this file?')) {
        const originalText = link.innerHTML;
        link.innerHTML = '<span class="loading-spinner"></span>';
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
setInterval(function() {
    fetch('api/check_pending_orders.php')
        .then(response => response.json())
        .then(data => {
            if (data.has_updates) {
                // Show notification or refresh page
                location.reload();
            }
        })
        .catch(error => console.error('Error checking orders:', error));
}, 60000); // Check every minute
</script>

<style>
.welcome-card {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
}

.stats-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}

.stats-icon {
    transition: transform 0.3s ease;
}

.stats-card:hover .stats-icon {
    transform: scale(1.1);
}

.order-item:last-child {
    border-bottom: none !important;
}

.download-item {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 12px;
    transition: background-color 0.3s ease;
}

.download-item:hover {
    background: #e9ecef;
}

.avatar-circle {
    transition: transform 0.3s ease;
}

.avatar-circle:hover {
    transform: scale(1.05);
}

@media (max-width: 768px) {
    .welcome-card h1 {
        font-size: 1.5rem;
    }
    
    .stats-card h3 {
        font-size: 1.5rem;
    }
}
</style>
