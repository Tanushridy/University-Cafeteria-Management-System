<?php
include('includes/head.php');
include('includes/db_connect.php');

$token = isset($_GET['token']) ? $_GET['token'] : '';
$error = '';
$success = '';
$email = '';
$debug = '';

// Check if token is provided
if (empty($token)) {
    $error = "Invalid or missing reset code";
} else {
    // Check if token exists and is not expired
    $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $error = "Invalid reset code";
    } else {
        $reset = $result->fetch_assoc();
        $email = $reset['email'];
        
        // Turn on debug output temporarily
        $debug = "Reset Code: " . $token . "<br>";
        $debug .= "Expires at: " . $reset['expires_at'] . "<br>";
        $debug .= "Current server time: " . date('Y-m-d H:i:s') . "<br>";
        
        // Use MySQL's date comparison directly instead of PHP time comparison
        $check_stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
        $check_stmt->bind_param("s", $token);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            $error = "Expired reset code. Please request a new one.";
        }
        $check_stmt->close();
    }
    $stmt->close();
}

// Handle form submission for password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $submitted_token = $_POST['token'];
    
    // Validate password
    if (empty($password)) {
        $error = "Password is required";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Verify token again
        $verify_stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
        $verify_stmt->bind_param("s", $submitted_token);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        
        if ($verify_result->num_rows === 0) {
            $error = "Invalid or expired reset code";
        } else {
            $reset_data = $verify_result->fetch_assoc();
            $email = $reset_data['email'];
            
            // Hash the new password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Update user password
            $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $update_stmt->bind_param("ss", $hashed_password, $email);
            
            if ($update_stmt->execute()) {
                // Delete used token
                $delete_stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
                $delete_stmt->bind_param("s", $submitted_token);
                $delete_stmt->execute();
                $delete_stmt->close();
                
                $success = "Your password has been reset successfully. You can now <a href='login.php'>login</a> with your new password.";
            } else {
                $error = "Error resetting password: " . $conn->error;
            }
            
            $update_stmt->close();
        }
        $verify_stmt->close();
    }
}
?>

<!-- Navigation Bar -->
<?php include 'includes/navbar.php'; ?>

<!-- Reset Password Section -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center" style="padding-top: 15rem; padding-bottom: 15rem;" >
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-danger text-white">
                        <h4 class="mb-0">Reset Password</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($debug)): ?>
                            <div class="alert alert-warning"><?php echo $debug; ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                            <div class="text-center mt-3">
                                <a href="login.php" class="btn btn-danger">Go to Login</a>
                            </div>
                        <?php elseif (!empty($error) && ($error == "Invalid reset code" || $error == "Expired reset code. Please request a new one." || $error == "Invalid or missing reset code")): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                            <div class="text-center mt-3">
                                <a href="forgot_password.php" class="btn btn-outline-danger">Request New Reset Code</a>
                            </div>
                        <?php else: ?>
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <div class="alert alert-info mb-4">
                                <p class="mb-0">Enter your new password below. The password must be at least 6 characters long.</p>
                            </div>
                            
                            <form method="POST" action="">
                                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" name="reset_password" class="btn btn-danger">
                                        <i class="fas fa-key me-2"></i>Reset Password
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include('includes/footer.php'); ?> 