<?php
$page_title = 'Products';
require_once 'pages/header.php';

// Get filter parameters
$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'latest';
$price_min = $_GET['price_min'] ?? '';
$price_max = $_GET['price_max'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Build query
$where_conditions = ["status = 'active'"];
$params = [];
$types = "";

if (!empty($category)) {
    $where_conditions[] = "category = ?";
    $params[] = $category;
    $types .= "s";
}

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR description LIKE ?)";
    $search_term = "%" . $search . "%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

if (!empty($price_min)) {
    $where_conditions[] = "price >= ?";
    $params[] = $price_min;
    $types .= "d";
}

if (!empty($price_max)) {
    $where_conditions[] = "price <= ?";
    $params[] = $price_max;
    $types .= "d";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Sort options
$sort_options = [
    'latest' => 'created_at DESC',
    'oldest' => 'created_at ASC',
    'price_low' => 'price ASC',
    'price_high' => 'price DESC',
    'name_asc' => 'title ASC',
    'name_desc' => 'title DESC',
    'popular' => 'sales DESC, views DESC'
];

$order_by = $sort_options[$sort] ?? 'created_at DESC';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM products $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_result = $stmt->get_result()->fetch_assoc();
$total_products = $total_result['total'];
$total_pages = ceil($total_products / $per_page);

// Get products
$sql = "SELECT * FROM products $where_clause ORDER BY $order_by LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$all_params = array_merge($params, [$per_page, $offset]);
$all_types = $types . "ii";
$stmt->bind_param($all_types, ...$all_params);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get categories for filter
$categories = get_categories();
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="bg-light py-3">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item active">Products</li>
        </ol>
    </div>
</nav>

<!-- Products Section -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <!-- Filters Sidebar -->
            <div class="col-lg-3 col-md-4 mb-4">
                <div class="filter-sidebar sticky-top" style="top: 80px;">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">Filters</h5>
                        <a href="index.php?page=products" class="text-decoration-none small">Clear all</a>
                    </div>
                    
                    <form method="GET" id="filter-form">
                        <input type="hidden" name="page" value="products">
                        
                        <!-- Search -->
                        <div class="filter-group">
                            <h6>Search</h6>
                            <div class="search-container">
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Search products..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <div id="search-results" class="search-results"></div>
                            </div>
                        </div>
                        
                        <!-- Categories -->
                        <div class="filter-group">
                            <h6>Categories</h6>
                            <div class="category-filters">
                                <?php foreach ($categories as $cat): ?>
                                    <div class="filter-option">
                                        <label class="d-flex align-items-center">
                                            <input type="radio" name="category" value="<?php echo htmlspecialchars($cat['category']); ?>"
                                                   <?php echo $category === $cat['category'] ? 'checked' : ''; ?>>
                                            <span class="ms-2"><?php echo htmlspecialchars($cat['category']); ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                                <div class="filter-option">
                                    <label class="d-flex align-items-center">
                                        <input type="radio" name="category" value=""
                                               <?php echo empty($category) ? 'checked' : ''; ?>>
                                        <span class="ms-2">All Categories</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Price Range -->
                        <div class="filter-group">
                            <h6>Price Range</h6>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="number" class="form-control" name="price_min" 
                                           placeholder="Min" min="0" step="0.01"
                                           value="<?php echo htmlspecialchars($price_min); ?>">
                                </div>
                                <div class="col-6">
                                    <input type="number" class="form-control" name="price_max" 
                                           placeholder="Max" min="0" step="0.01"
                                           value="<?php echo htmlspecialchars($price_max); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sort -->
                        <div class="filter-group">
                            <h6>Sort By</h6>
                            <select class="form-select" name="sort">
                                <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest First</option>
                                <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                                <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                                <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                    </form>
                </div>
            </div>
            
            <!-- Products Grid -->
            <div class="col-lg-9 col-md-8">
                <!-- Results Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="mb-1">
                            <?php if (!empty($category)): ?>
                                <?php echo htmlspecialchars($category); ?>
                            <?php elseif (!empty($search)): ?>
                                Search Results for "<?php echo htmlspecialchars($search); ?>"
                            <?php else: ?>
                                All Products
                            <?php endif; ?>
                        </h4>
                        <p class="text-muted mb-0">
                            Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products
                        </p>
                    </div>
                    
                    <!-- View Toggle -->
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-secondary active" onclick="setViewMode('grid')">
                            <i class="fas fa-th"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="setViewMode('list')">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Products Grid -->
                <div id="products-container" class="product-grid">
                    <?php if (empty($products)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                            <h4>No products found</h4>
                            <p class="text-muted">Try adjusting your filters or search terms</p>
                            <a href="index.php?page=products" class="btn btn-primary">Clear Filters</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <div class="product-card">
                                <?php if ($product['featured']): ?>
                                    <span class="product-badge">Featured</span>
                                <?php endif; ?>
                                
                                <div class="product-image-container">
                                    <img src="<?php echo $product['image'] ?: 'https://via.placeholder.com/300x200/e5e7eb/6b7280?text=Product'; ?>" 
                                         alt="<?php echo htmlspecialchars($product['title']); ?>" 
                                         class="card-img-top">
                                </div>
                                
                                <div class="card-body">
                                    <div class="mb-2">
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category']); ?></span>
                                        <?php if ($product['sales'] > 0): ?>
                                            <span class="badge bg-success ms-1"><?php echo $product['sales']; ?> sold</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <h5 class="card-title"><?php echo htmlspecialchars($product['title']); ?></h5>
                                    <p class="card-text text-muted small">
                                        <?php echo substr(htmlspecialchars($product['description']), 0, 80) . '...'; ?>
                                    </p>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="price-tag">$<?php echo number_format($product['price'], 2); ?></span>
                                        <small class="text-muted">
                                            <i class="fas fa-eye"></i> <?php echo number_format($product['views']); ?>
                                        </small>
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
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Product pagination" class="mt-5">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo buildPaginationUrl($page - 1); ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++):
                            ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?php echo buildPaginationUrl($i); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo buildPaginationUrl($page + 1); ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once 'pages/footer.php'; ?>

<?php
function buildPaginationUrl($page_num) {
    $params = $_GET;
    $params['page_num'] = $page_num;
    unset($params['page']);
    return 'index.php?page=products&' . http_build_query($params);
}
?>

<script>
// View mode toggle
function setViewMode(mode) {
    const container = document.getElementById('products-container');
    const buttons = document.querySelectorAll('.btn-group .btn');
    
    buttons.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    
    if (mode === 'list') {
        container.classList.remove('product-grid');
        container.classList.add('product-list');
    } else {
        container.classList.remove('product-list');
        container.classList.add('product-grid');
    }
}

// Auto-submit filters on change
document.querySelectorAll('#filter-form input, #filter-form select').forEach(element => {
    element.addEventListener('change', function() {
        if (this.type === 'text' && this.name === 'search') {
            return; // Don't auto-submit search
        }
        document.getElementById('filter-form').submit();
    });
});

// Search with debounce
let searchTimeout;
document.querySelector('input[name="search"]').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const query = this.value.trim();
    
    if (query.length >= 2) {
        searchTimeout = setTimeout(() => {
            document.getElementById('filter-form').submit();
        }, 500);
    }
});

// Add to cart function
function addToCart(productId) {
    cartManager.addToCart(productId);
}
</script>
