<?php
session_start();
include 'includes/head.php';
require_once 'includes/db_connect.php';
?>

<body>
    

    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Login/Signup Section -->
    <section class="auth-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="auth-card">
                        <?php
                        // Initialize variables
                        $error = '';
                        $success = '';

                        // Handle login form submission
                        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
                            $email = sanitizeInput($_POST['email']);
                            $password = $_POST['password'];
                            
                            if (empty($email) || empty($password)) {
                                $error = "Email and password are required";
                            } else {
                                // Check if user exists
                                $stmt = $pdo->prepare("SELECT id, username, email, password, role, full_name FROM users WHERE email = ?");
                                $stmt->execute([$email]);
                                $user = $stmt->fetch();
                                
                                if ($user) {
                                    // Verify password
                                    if (password_verify($password, $user['password'])) {
                                        // Set session variables
                                        $_SESSION['user_id'] = $user['id'];
                                        $_SESSION['username'] = $user['username'];
                                        $_SESSION['email'] = $user['email'];
                                        $_SESSION['full_name'] = $user['full_name'];
                                        $_SESSION['role'] = $user['role'];
                                        // For backwards compatibility
                                        $_SESSION['is_admin'] = ($user['role'] == 'admin') ? 1 : 0;
                                        $_SESSION['logged_in'] = true;
                                        
                                        // Redirect to profile page
                                        header("Location: profile.php");
                                        exit();
                                    } else {
                                        $error = "Invalid password";
                                    }
                                } else {
                                    $error = "User not found";
                                }
                            }
                        }
                        ?>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                    
                        <div class="card-body">
                            <h2 class="auth-title text-center">Welcome Back!</h2>
                            <p class="auth-subtitle text-center mb-4">Sign in to your account to order food and access your profile.</p>
                            
                            <form method="post" action="">
                                <div class="form-group mb-3">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" name="email" placeholder="Email Address" required>
                                    </div>
                                </div>
                                <div class="form-group mb-3">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" name="password" placeholder="Password" required>
                                    </div>
                                </div>
                                <div class="form-check mb-3">
                                    <a href="forgot_password.php" class="float-end text-danger">Forgot Password?</a>
                                </div>
                                <div class="d-grid gap-2">
                                    <button type="submit" name="login" class="btn btn-danger btn-lg">Login <i class="fas fa-sign-in-alt ms-2"></i></button>
                                </div>
                            </form>
                            
                            <div class="text-center mt-4">
                                <p>Don't have an account yet?</p>
                                <a href="signup.php" class="btn btn-outline-danger btn-lg w-100">
                                    <i class="fas fa-user-plus me-2"></i>Create a New Account
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <?php
    if (function_exists('include_all_js')) {
        include_all_js();
    }
    ?>
</body>
</html>