<?php
$page_title = 'Reset Password';
require_once 'pages/header.php';

$token = $_GET['token'] ?? '';
if (empty($token)) {
    $_SESSION['error'] = 'Invalid reset token';
    redirect('index.php?page=forgot_password');
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card shadow-lg">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <div class="mb-3">
                            <i class="fas fa-key fa-3x text-success"></i>
                        </div>
                        <h2 class="fw-bold text-gradient">Reset Password</h2>
                        <p class="text-muted">Create a new password for your account</p>
                    </div>
                    
                    <form method="POST" action="auth.php">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required 
                                       placeholder="Enter new password" minlength="6">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password')">
                                    <i class="fas fa-eye" id="password-toggle"></i>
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
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required 
                                       placeholder="Confirm new password">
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
                        
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-success btn-lg" id="submitBtn">
                                <i class="fas fa-check me-2"></i>Reset Password
                            </button>
                        </div>
                        
                        <div class="text-center">
                            <a href="index.php?page=login" class="text-decoration-none">
                                <i class="fas fa-arrow-left me-1"></i>Back to Login
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Security Tips -->
            <div class="alert alert-warning mt-4">
                <h6><i class="fas fa-shield-alt me-2"></i>Security Tips</h6>
                <ul class="small mb-0">
                    <li>Use a unique password that you haven't used elsewhere</li>
                    <li>Avoid using personal information like birthdays or names</li>
                    <li>Consider using a password manager to generate strong passwords</li>
                    <li>Enable two-factor authentication if available</li>
                </ul>
            </div>
        </div>
    </div>
</div>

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
    const password = document.getElementById('password').value;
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

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long');
        return false;
    }
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match');
        return false;
    }
    
    // Show loading state
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.innerHTML = '<span class="loading-spinner"></span> Resetting...';
    submitBtn.disabled = true;
});

// Real-time validation
document.getElementById('password').addEventListener('input', function() {
    checkPasswordStrength(this.value);
    checkPasswordMatch();
});

document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

// Auto-focus on password field
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('password').focus();
});
</script>
