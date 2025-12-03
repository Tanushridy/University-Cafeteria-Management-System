<?php
include('includes/head.php');
include('includes/db_connect.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_request'])) {
    $email = sanitizeInput($_POST['email']);
    
    // Validate email
    if (empty($email)) {
        $error = "Email is required";
    } else {
        // Check if user exists and has valid role
        $stmt = $conn->prepare("SELECT id, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Check if user has valid role (student or normal)
            if ($user['role'] !== 'student' && $user['role'] !== 'normal') {
                $error = "No user found with this email address.";
                $stmt->close();
            } else {
                // Generate a universal reset code (simpler than token)
                $reset_code = "RESET" . rand(1000, 9999); // Simple 4-digit code with RESET prefix
                $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours')); // Extend to 24 hours
                
                // Delete any existing tokens for this email
                $delete_stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                $delete_stmt->bind_param("s", $email);
                $delete_stmt->execute();
                $delete_stmt->close();
                
                // Store code in database
                $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $email, $reset_code, $expires_at);
                
                if ($stmt->execute()) {
                    // Display the reset code directly instead of sending email
                    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/cafeP/reset_password.php?token=" . $reset_code;
                    
                
                    $success = "
                        <div class='alert alert-info'>
                            <h5>Your password reset code is: <strong class='text-danger'>{$reset_code}</strong></h5>
                            <p>Use this code to reset your password. The code will expire in 1 hour.</p>
                            <a href='{$reset_link}' class='btn btn-danger mt-2'>Click here to reset password</a>
                        </div>";
                } else {
                    $error = "Error generating reset token: " . $conn->error;
                }
                
                $stmt->close();
            }
        } else {
            $error = "No user found with this email address.";
            $stmt->close();
        }
    }
}
?>

<!-- Navigation Bar -->
<?php include 'includes/navbar.php'; ?>

<!-- Forgot Password Section -->
<section class="py-6" style="padding-top: 8rem;padding-bottom: 8rem;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-danger text-white">
                        <h4 class="mb-0">Forgot Password</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success)): ?>
                            <div class="mt-2"><?php echo $success; ?></div>
                            <div class="text-center mt-3">
                                <a href="login.php" class="btn btn-outline-danger">Back to Login</a>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-4">Enter your email address and we'll generate a reset code for you to reset your password.</p>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" name="reset_request" class="btn btn-danger">
                                        <i class="fas fa-key me-2"></i>Generate Reset Code
                                    </button>
                                </div>
                            </form>
                            <div class="text-center mt-3">
                                <a href="login.php" class="text-decoration-none">Remember your password? Login</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include('includes/footer.php'); ?> 