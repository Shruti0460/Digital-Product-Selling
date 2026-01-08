<?php
// Helper Functions

function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

function send_email($to, $subject, $message) {
    $headers = "From: " . ADMIN_EMAIL . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

function format_price($price, $currency = 'USD') {
    return number_format($price, 2) . ' ' . $currency;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function get_user_by_id($user_id) {
    global $conn;
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function get_product_by_id($product_id) {
    global $conn;
    $sql = "SELECT * FROM products WHERE id = ? AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function get_all_products($limit = null, $category = null) {
    global $conn;
    $sql = "SELECT * FROM products WHERE status = 'active'";
    
    if ($category) {
        $sql .= " AND category = ?";
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT ?";
    }
    
    $stmt = $conn->prepare($sql);
    
    if ($category && $limit) {
        $stmt->bind_param("si", $category, $limit);
    } elseif ($category) {
        $stmt->bind_param("s", $category);
    } elseif ($limit) {
        $stmt->bind_param("i", $limit);
    }
    
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function get_categories() {
    global $conn;
    $sql = "SELECT DISTINCT category FROM products WHERE status = 'active' ORDER BY category";
    $result = $conn->query($sql);
    return $result->fetch_all(MYSQLI_ASSOC);
}

function search_products($query) {
    global $conn;
    $sql = "SELECT * FROM products WHERE status = 'active' AND (title LIKE ? OR description LIKE ?) ORDER BY created_at DESC";
    $search_term = "%" . $query . "%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $search_term, $search_term);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function add_to_cart($user_id, $product_id, $quantity = 1) {
    global $conn;
    
    // Check if product is already in cart
    $sql = "SELECT * FROM cart WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    
    if ($existing) {
        // Update quantity
        $sql = "UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
    } else {
        // Add new item
        $sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $user_id, $product_id, $quantity);
    }
    
    return $stmt->execute();
}

function get_cart_items($user_id) {
    global $conn;
    $sql = "SELECT c.*, p.title, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function get_cart_total($user_id) {
    global $conn;
    $sql = "SELECT SUM(c.quantity * p.price) as total FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['total'] ?? 0;
}

function clear_cart($user_id) {
    global $conn;
    $sql = "DELETE FROM cart WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    return $stmt->execute();
}

function create_order($user_id, $total_amount, $payment_method, $payment_id = null) {
    global $conn;
    
    $order_id = generate_token(8);
    $status = 'pending';
    
    $sql = "INSERT INTO orders (order_id, user_id, total_amount, payment_method, payment_id, status) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sidsss", $order_id, $user_id, $total_amount, $payment_method, $payment_id, $status);
    
    if ($stmt->execute()) {
        // Add order items
        $cart_items = get_cart_items($user_id);
        $order_db_id = $conn->insert_id;
        
        foreach ($cart_items as $item) {
            $sql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiid", $order_db_id, $item['product_id'], $item['quantity'], $item['price']);
            $stmt->execute();
        }
        
        // Clear cart
        clear_cart($user_id);
        
        return $order_id;
    }
    
    return false;
}

function get_user_orders($user_id) {
    global $conn;
    $sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function get_order_items($order_id) {
    global $conn;
    $sql = "SELECT oi.*, p.title FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function validate_coupon($code, $user_id) {
    global $conn;
    $current_date = date('Y-m-d H:i:s');
    
    $sql = "SELECT * FROM coupons WHERE code = ? AND status = 'active' AND (expiry_date IS NULL OR expiry_date > ?) AND (usage_limit IS NULL OR times_used < usage_limit)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $code, $current_date);
    $stmt->execute();
    $coupon = $stmt->get_result()->fetch_assoc();
    
    if ($coupon) {
        // Check if user has already used this coupon
        $sql = "SELECT * FROM coupon_usage WHERE coupon_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $coupon['id'], $user_id);
        $stmt->execute();
        $usage = $stmt->get_result()->fetch_assoc();
        
        if (!$usage || $coupon['usage_limit_per_user'] > count($usage)) {
            return $coupon;
        }
    }
    
    return false;
}

function apply_coupon($coupon_id, $user_id, $order_id) {
    global $conn;
    
    $sql = "INSERT INTO coupon_usage (coupon_id, user_id, order_id) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $coupon_id, $user_id, $order_id);
    
    if ($stmt->execute()) {
        // Update coupon usage count
        $sql = "UPDATE coupons SET times_used = times_used + 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $coupon_id);
        return $stmt->execute();
    }
    
    return false;
}

function upload_file($file, $upload_path = UPLOAD_PATH) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return false;
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return false;
        default:
            return false;
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, ALLOWED_FILE_TYPES)) {
        return false;
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return false;
    }
    
    $new_filename = generate_token(16) . '.' . $file_extension;
    $upload_file = $upload_path . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $upload_file)) {
        return $new_filename;
    }
    
    return false;
}

function log_activity($user_id, $action, $details = '') {
    global $conn;
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    $sql = "INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issss", $user_id, $action, $details, $ip_address, $user_agent);
    return $stmt->execute();
}
?>
