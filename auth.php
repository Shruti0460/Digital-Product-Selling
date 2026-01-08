<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'register':
            handle_registration();
            break;
        case 'login':
            handle_login();
            break;
        case 'forgot_password':
            handle_forgot_password();
            break;
        case 'reset_password':
            handle_reset_password();
            break;
        case 'logout':
            handle_logout();
            break;
    }
}

function handle_registration() {
    global $conn;
    
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $errors[] = "All fields are required";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Check if email already exists
    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Email already registered";
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode('<br>', $errors);
        redirect('index.php?page=register');
    }
    
    // Register user
    $hashed_password = hash_password($password);
    $verification_token = generate_token(32);
    
    $sql = "INSERT INTO users (name, email, password, verification_token) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $name, $email, $hashed_password, $verification_token);
    
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        
        // Log activity
        log_activity($user_id, 'user_registered', "New user registration: $email");
        
        // Send verification email (optional)
        $verification_link = SITE_URL . "auth.php?verify=" . $verification_token;
        $subject = "Verify your email address";
        $message = "Please click the following link to verify your email address: <a href='$verification_link'>$verification_link</a>";
        // send_email($email, $subject, $message);
        
        $_SESSION['success'] = "Registration successful! You can now login.";
        redirect('index.php?page=login');
    } else {
        $_SESSION['error'] = "Registration failed. Please try again.";
        redirect('index.php?page=register');
    }
}

function handle_login() {
    global $conn;
    
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? 1 : 0;
    
    $errors = [];
    
    if (empty($email) || empty($password)) {
        $errors[] = "Email and password are required";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode('<br>', $errors);
        redirect('index.php?page=login');
    }
    
    // Check user credentials
    $sql = "SELECT * FROM users WHERE email = ? AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user && verify_password($password, $user['password'])) {
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        
        // Remember me functionality
        if ($remember) {
            $token = generate_token(32);
            setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/'); // 30 days
            
            // Store token in database (you'd need to add remember_token column to users table)
        }
        
        // Log activity
        log_activity($user['id'], 'user_login', "User login: $email");
        
        // Redirect based on role
        if ($user['role'] === 'admin') {
            redirect('admin/index.php');
        } else {
            redirect('index.php?page=dashboard');
        }
    } else {
        $_SESSION['error'] = "Invalid email or password";
        redirect('index.php?page=login');
    }
}

function handle_forgot_password() {
    global $conn;
    
    $email = clean_input($_POST['email']);
    
    if (empty($email)) {
        $_SESSION['error'] = "Email is required";
        redirect('index.php?page=forgot_password');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email format";
        redirect('index.php?page=forgot_password');
    }
    
    // Check if user exists
    $sql = "SELECT * FROM users WHERE email = ? AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user) {
        // Generate reset token
        $reset_token = generate_token(32);
        $reset_token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Update user with reset token
        $sql = "UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $reset_token, $reset_token_expiry, $user['id']);
        $stmt->execute();
        
        // Send reset email
        $reset_link = SITE_URL . "index.php?page=reset_password&token=" . $reset_token;
        $subject = "Reset your password";
        $message = "Please click the following link to reset your password: <a href='$reset_link'>$reset_link</a><br>This link will expire in 1 hour.";
        
        if (send_email($email, $subject, $message)) {
            $_SESSION['success'] = "Password reset link has been sent to your email.";
        } else {
            $_SESSION['error'] = "Failed to send reset email. Please try again.";
        }
        
        log_activity($user['id'], 'password_reset_requested', "Password reset requested: $email");
    } else {
        $_SESSION['error'] = "Email not found";
    }
    
    redirect('index.php?page=forgot_password');
}

function handle_reset_password() {
    global $conn;
    
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    if (empty($password) || empty($confirm_password)) {
        $errors[] = "Password and confirm password are required";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode('<br>', $errors);
        redirect("index.php?page=reset_password&token=$token");
    }
    
    // Verify token
    $sql = "SELECT * FROM users WHERE reset_token = ? AND reset_token_expiry > NOW() AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user) {
        // Update password
        $hashed_password = hash_password($password);
        
        $sql = "UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $hashed_password, $user['id']);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Password reset successful! Please login with your new password.";
            log_activity($user['id'], 'password_reset', "Password reset completed");
            redirect('index.php?page=login');
        } else {
            $_SESSION['error'] = "Failed to reset password. Please try again.";
            redirect("index.php?page=reset_password&token=$token");
        }
    } else {
        $_SESSION['error'] = "Invalid or expired reset token";
        redirect('index.php?page=forgot_password');
    }
}

function handle_logout() {
    if (is_logged_in()) {
        log_activity($_SESSION['user_id'], 'user_logout', "User logout: " . $_SESSION['user_email']);
    }
    
    // Destroy session
    session_destroy();
    
    // Clear remember token cookie
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    redirect('index.php');
}

// Handle email verification
if (isset($_GET['verify'])) {
    $token = $_GET['verify'];
    
    $sql = "SELECT * FROM users WHERE verification_token = ? AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user) {
        $sql = "UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user['id']);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Email verified successfully! You can now login.";
            log_activity($user['id'], 'email_verified', "Email verified: " . $user['email']);
        } else {
            $_SESSION['error'] = "Failed to verify email. Please try again.";
        }
    } else {
        $_SESSION['error'] = "Invalid verification token";
    }
    
    redirect('index.php?page=login');
}
?>
