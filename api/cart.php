<?php
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit();
}

header('Content-Type: application/json');

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

switch ($action) {
    case 'add':
        handleAddToCart();
        break;
    case 'remove':
        handleRemoveFromCart();
        break;
    case 'update':
        handleUpdateCart();
        break;
    case 'get':
        handleGetCart();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleAddToCart() {
    global $conn;
    
    $product_id = (int)($_POST['product_id'] ?? $input['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? $input['quantity'] ?? 1);
    $user_id = $_SESSION['user_id'];
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        return;
    }
    
    // Check if product exists and is active
    $product = get_product_by_id($product_id);
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        return;
    }
    
    // Add to cart
    if (add_to_cart($user_id, $product_id, $quantity)) {
        $cart_items = get_cart_items($user_id);
        echo json_encode([
            'success' => true,
            'message' => 'Product added to cart',
            'cart_count' => count($cart_items),
            'cart_total' => get_cart_total($user_id)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add to cart']);
    }
}

function handleRemoveFromCart() {
    global $conn;
    
    $product_id = (int)($_POST['product_id'] ?? $input['product_id'] ?? 0);
    $user_id = $_SESSION['user_id'];
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        return;
    }
    
    $sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $product_id);
    
    if ($stmt->execute()) {
        $cart_items = get_cart_items($user_id);
        echo json_encode([
            'success' => true,
            'message' => 'Product removed from cart',
            'cart_count' => count($cart_items),
            'cart_total' => get_cart_total($user_id)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove from cart']);
    }
}

function handleUpdateCart() {
    global $conn;
    
    $product_id = (int)($_POST['product_id'] ?? $input['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? $input['quantity'] ?? 1);
    $user_id = $_SESSION['user_id'];
    
    if ($product_id <= 0 || $quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
        return;
    }
    
    $sql = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $quantity, $user_id, $product_id);
    
    if ($stmt->execute()) {
        $cart_items = get_cart_items($user_id);
        echo json_encode([
            'success' => true,
            'message' => 'Cart updated',
            'cart_count' => count($cart_items),
            'cart_total' => get_cart_total($user_id)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update cart']);
    }
}

function handleGetCart() {
    $user_id = $_SESSION['user_id'];
    $cart_items = get_cart_items($user_id);
    $cart_total = get_cart_total($user_id);
    
    echo json_encode([
        'success' => true,
        'cart_items' => $cart_items,
        'cart_count' => count($cart_items),
        'cart_total' => $cart_total
    ]);
}
?>
