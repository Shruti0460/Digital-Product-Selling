<?php
$page_title = 'Profile Settings';
require_once 'pages/header.php';

// Redirect if not logged in
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please login to access your profile';
    redirect('index.php?page=login');
}

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_profile':
            handleProfileUpdate();
            break;
        case 'change_password':
            handlePasswordChange();
            break;
    }
}

function handleProfileUpdate() {
    global $conn, $user_id;
    
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    
    $errors = [];
    
    if (empty($name) || empty($email)) {
        $errors[] = "Name and email are required";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email is already used by another user
    $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $email, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Email is already registered by another user";
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode('<br>', $errors);
        return;
    }
    
    // Update profile
    $sql = "UPDATE users SET name = ?, email = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $name, $email, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['success'] = "Profile updated successfully";
        log_activity($user_id, 'profile_updated', "Profile updated: $email");
    } else {
        $_SESSION['error'] = "Failed to update profile";
    }
}

function handlePasswordChange() {
    global $conn, $user_id;
    
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $errors[] = "All password fields are required";
    }
    
    if (strlen($new_password) < 6) {
        $errors[] = "New password must be at least 6 characters";
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = "New passwords do not match";
    }
    
    // Verify current password
    $sql = "SELECT password FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $current_user = $stmt->get_result()->fetch_assoc();
    
    if (!verify_password($current_password, $current_user['password'])) {
        $errors[] = "Current password is incorrect";
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode('<br>', $errors);
        return;
    }
    
    // Update password
    $hashed_password = hash_password($new_password);
    $sql = "UPDATE users SET password = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $hashed_password, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Password changed successfully";
        log_activity($user_id, 'password_changed', "Password changed");
    } else {
        $_SESSION['error'] = "Failed to change password";
    }
}
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="bg-light py-3">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="index.php?page=dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Profile Settings</li>
        </ol>
    </div>
</nav>

<!-- Profile Section -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h2 class="mb-4">Profile Settings</h2>
                
                <!-- Profile Tabs -->
                <ul class="nav nav-tabs mb-4" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="personal-tab" data-bs-toggle="tab" data-bs-target="#personal" type="button">
                            <i class="fas fa-user me-2"></i>Personal Information
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button">
                            <i class="fas fa-lock me-2"></i>Security
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="activity-tab" data-bs-toggle="tab" data-bs-target="#activity" type="button">
                            <i class="fas fa-history me-2"></i>Activity Log
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="profileTabsContent">
                    <!-- Personal Information Tab -->
                    <div class="tab-pane fade show active" id="personal" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="text-center mb-4">
                                        <div class="avatar-circle bg-primary bg-gradient text-white d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 100px; height: 100px; font-size: 2.5rem; font-weight: bold;">
                                            <?php echo strtoupper(substr($user['name'], 0, 2)); ?>
                                        </div>
                                        <h5><?php echo htmlspecialchars($user['name']); ?></h5>
                                        <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="name" class="form-label">Full Name</label>
                                            <input type="text" class="form-control" id="name" name="name" 
                                                   value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Account Type</label>
                                            <input type="text" class="form-control" value="<?php echo ucfirst($user['role']); ?>" readonly>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Account Status</label>
                                            <input type="text" class="form-control" value="<?php echo ucfirst($user['status']); ?>" readonly>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Member Since</label>
                                            <input type="text" class="form-control" value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>" readonly>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email Verified</label>
                                            <input type="text" class="form-control" value="<?php echo $user['email_verified'] ? 'Yes' : 'No'; ?>" readonly>
                                        </div>
                                    </div>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Save Changes
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Security Tab -->
                    <div class="tab-pane fade" id="security" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="mb-4">Change Password</h5>
                                
                                <form method="POST">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Current Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('current_password')">
                                                <i class="fas fa-eye" id="current_password-toggle"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">New Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password')">
                                                <i class="fas fa-eye" id="new_password-toggle"></i>
                                            </button>
                                        </div>
                                        <div class="mt-2">
                                            <div class="progress" style="height: 5px;">
                                                <div class="progress-bar" id="password-strength" role="progressbar" style="width: 0%"></div>
                                            </div>
                                            <small class="text-muted" id="password-strength-text">Password strength</small>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')">
                                                <i class="fas fa-eye" id="confirm_password-toggle"></i>
                                            </button>
                                        </div>
                                        <small class="text-muted" id="password-match-text"></small>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <h6><i class="fas fa-lightbulb me-2"></i>Password Requirements</h6>
                                        <ul class="small mb-0">
                                            <li>At least 6 characters long</li>
                                            <li>Include both uppercase and lowercase letters</li>
                                            <li>Include at least one number</li>
                                            <li>Include at least one special character</li>
                                        </ul>
                                    </div>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-key me-2"></i>Change Password
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Security Settings -->
                        <div class="card mt-4">
                            <div class="card-body">
                                <h5 class="mb-4">Security Settings</h5>
                                
                                <div class="security-options">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <h6 class="mb-1">Two-Factor Authentication</h6>
                                            <small class="text-muted">Add an extra layer of security to your account</small>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="2fa" disabled>
                                            <label class="form-check-label" for="2fa"></label>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <h6 class="mb-1">Email Notifications</h6>
                                            <small class="text-muted">Receive email alerts for account activity</small>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="email-notifications" checked>
                                            <label class="form-check-label" for="email-notifications"></label>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">Login Alerts</h6>
                                            <small class="text-muted">Get notified when someone logs into your account</small>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="login-alerts" checked>
                                            <label class="form-check-label" for="login-alerts"></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Activity Log Tab -->
                    <div class="tab-pane fade" id="activity" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="mb-4">Recent Activity</h5>
                                
                                <?php
                                $activity_sql = "SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 20";
                                $stmt = $conn->prepare($activity_sql);
                                $stmt->bind_param("i", $user_id);
                                $stmt->execute();
                                $activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                                ?>
                                
                                <?php if (empty($activities)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No recent activity</p>
                                    </div>
                                <?php else: ?>
                                    <div class="activity-list">
                                        <?php foreach ($activities as $activity): ?>
                                            <div class="activity-item border-bottom pb-3 mb-3">
                                                <div class="d-flex align-items-start">
                                                    <div class="activity-icon me-3">
                                                        <?php
                                                        $icon = 'fa-circle';
                                                        $color = 'text-secondary';
                                                        
                                                        switch ($activity['action']) {
                                                            case 'user_login':
                                                                $icon = 'fa-sign-in-alt';
                                                                $color = 'text-success';
                                                                break;
                                                            case 'user_logout':
                                                                $icon = 'fa-sign-out-alt';
                                                                $color = 'text-warning';
                                                                break;
                                                            case 'profile_updated':
                                                                $icon = 'fa-user-edit';
                                                                $color = 'text-info';
                                                                break;
                                                            case 'password_changed':
                                                                $icon = 'fa-key';
                                                                $color = 'text-danger';
                                                                break;
                                                            case 'order_created':
                                                                $icon = 'fa-shopping-cart';
                                                                $color = 'text-primary';
                                                                break;
                                                            case 'file_downloaded':
                                                                $icon = 'fa-download';
                                                                $color = 'text-success';
                                                                break;
                                                        }
                                                        ?>
                                                        <i class="fas <?php echo $icon; ?> <?php echo $color; ?>"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1"><?php echo ucfirst(str_replace('_', ' ', $activity['action'])); ?></h6>
                                                        <?php if ($activity['details']): ?>
                                                            <p class="text-muted small mb-1"><?php echo htmlspecialchars($activity['details']); ?></p>
                                                        <?php endif; ?>
                                                        <small class="text-muted">
                                                            <?php echo date('M j, Y, g:i A', strtotime($activity['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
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
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const toggle = document.getElementById(fieldId + '-toggle');
    
    if (field.type === 'password') {
        field.type = 'text';
        toggle.classList.remove('fa-eye');
        toggle.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        toggle.classList.remove('fa-eye-slash');
        toggle.classList.add('fa-eye');
    }
}

// Password strength checker
function checkPasswordStrength(password) {
    let strength = 0;
    let feedback = '';
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    const strengthBar = document.getElementById('password-strength');
    const strengthText = document.getElementById('password-strength-text');
    
    switch (strength) {
        case 0:
        case 1:
            strengthBar.style.width = '25%';
            strengthBar.className = 'progress-bar bg-danger';
            feedback = 'Weak password';
            break;
        case 2:
            strengthBar.style.width = '50%';
            strengthBar.className = 'progress-bar bg-warning';
            feedback = 'Fair password';
            break;
        case 3:
            strengthBar.style.width = '75%';
            strengthBar.className = 'progress-bar bg-info';
            feedback = 'Good password';
            break;
        case 4:
            strengthBar.style.width = '100%';
            strengthBar.className = 'progress-bar bg-success';
            feedback = 'Strong password';
            break;
    }
    
    strengthText.textContent = feedback;
    return strength;
}

// Password match checker
function checkPasswordMatch() {
    const password = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const matchText = document.getElementById('password-match-text');
    
    if (confirmPassword === '') {
        matchText.textContent = '';
        return true;
    }
    
    if (password === confirmPassword) {
        matchText.textContent = 'Passwords match';
        matchText.className = 'text-success small';
        return true;
    } else {
        matchText.textContent = 'Passwords do not match';
        matchText.className = 'text-danger small';
        return false;
    }
}

// Real-time validation
document.getElementById('new_password').addEventListener('input', function() {
    checkPasswordStrength(this.value);
    checkPasswordMatch();
});

document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

// Form validation
document.querySelector('form[action*="change_password"]').addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (newPassword.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long');
        return false;
    }
    
    if (newPassword !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match');
        return false;
    }
});

// Avatar animation
document.querySelector('.avatar-circle').addEventListener('mouseenter', function() {
    this.style.transform = 'scale(1.05)';
});

document.querySelector('.avatar-circle').addEventListener('mouseleave', function() {
    this.style.transform = 'scale(1)';
});
</script>

<style>
.avatar-circle {
    transition: transform 0.3s ease;
    cursor: pointer;
}

.activity-item:last-child {
    border-bottom: none !important;
}

.activity-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    border-radius: 50%;
    font-size: 1.2rem;
}

.security-options .form-check-input:checked {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
}

@media (max-width: 768px) {
    .nav-tabs .nav-link {
        font-size: 0.9rem;
        padding: 8px 12px;
    }
}
</style>
