<?php
$page_title = 'Forgot Password';
require_once 'pages/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card shadow-lg">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <div class="mb-3">
                            <i class="fas fa-lock fa-3x text-primary"></i>
                        </div>
                        <h2 class="fw-bold text-gradient">Forgot Password?</h2>
                        <p class="text-muted">Enter your email address and we'll send you a link to reset your password.</p>
                    </div>
                    
                    <form method="POST" action="auth.php">
                        <input type="hidden" name="action" value="forgot_password">
                        
                        <div class="mb-4">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" required 
                                       placeholder="Enter your registered email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            </div>
                            <small class="text-muted">Make sure to enter the email you used during registration.</small>
                        </div>
                        
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane me-2"></i>Send Reset Link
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
            
            <!-- Instructions -->
            <div class="alert alert-info mt-4">
                <h6><i class="fas fa-info-circle me-2"></i>Password Reset Instructions</h6>
                <ol class="small mb-0">
                    <li>Enter your registered email address</li>
                    <li>Check your email for the reset link (check spam folder too)</li>
                    <li>Click the link to create a new password</li>
                    <li>The reset link will expire in 1 hour for security</li>
                </ol>
            </div>
            
            <!-- Security Notice -->
            <div class="alert alert-warning mt-3">
                <h6><i class="fas fa-shield-alt me-2"></i>Security Notice</h6>
                <small class="d-block">If you didn't request a password reset, please ignore this email. Your password will remain unchanged.</small>
            </div>
        </div>
    </div>
</div>

<?php require_once 'pages/footer.php'; ?>

<script>
// Auto-focus on email field
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('email').focus();
});

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value;
    const submitBtn = document.querySelector('button[type="submit"]');
    
    if (!email) {
        e.preventDefault();
        alert('Please enter your email address');
        return false;
    }
    
    // Show loading state
    submitBtn.innerHTML = '<span class="loading-spinner"></span> Sending...';
    submitBtn.disabled = true;
});
</script>
