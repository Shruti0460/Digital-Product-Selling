<?php
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit();
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'validate':
        handleValidateCoupon();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleValidateCoupon() {
    $code = clean_input($_POST['code'] ?? '');
    $user_id = $_SESSION['user_id'];
    
    if (empty($code)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a coupon code']);
        return;
    }
    
    $coupon = validate_coupon($code, $user_id);
    
    if ($coupon) {
        $cart_total = get_cart_total($user_id);
        $discount = 0;
        
        if ($coupon['type'] === 'fixed') {
            $discount = min($coupon['value'], $cart_total);
            $message = "Coupon applied! You saved $" . number_format($discount, 2);
        } else {
            $discount = ($cart_total * $coupon['value']) / 100;
            $message = "Coupon applied! You saved $" . number_format($discount, 2) . " (" . $coupon['value'] . "%)";
        }
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'discount' => $discount,
            'coupon' => $coupon
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid or expired coupon code'
        ]);
    }
}
?>
