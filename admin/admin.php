<?php
session_start();
require_once '../includes/db_connect.php';

// Check if already logged in
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username_or_email = filter_var($_POST['username_or_email'], FILTER_SANITIZE_STRING);
    $password = $_POST['password'];

    if (empty($username_or_email) || empty($password)) {
        $error = "All fields are required";
    } else {
        // Add debug logging
        error_log("Login attempt with: " . $username_or_email);
        
        $is_email = filter_var($username_or_email, FILTER_VALIDATE_EMAIL);
        
        if ($is_email) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin'");
        }
        
        $stmt->execute([$username_or_email]);
        $admin = $stmt->fetch();

        // Add debug logging
        if ($admin) {
            error_log("User found, verifying password");
            if (password_verify($password, $admin['password'])) {
                error_log("Password verified successfully");
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['is_admin'] = 1;
                $_SESSION['role'] = $admin['role'];
                header('Location: dashboard.php');
                exit();
            } else {
                error_log("Password verification failed");
                $error = "Invalid password";
            }
        } else {
            error_log("No admin user found with provided credentials");
            $error = "Invalid credentials or not an admin";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Campus Dining Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .admin-login {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background-color:rgb(172, 214, 255);
        }
        .login-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 0 35px rgba(28, 26, 26, 0.94);
        }
    </style>
</head>
<body>

<div class="admin-login">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="login-card">
                    <h3 class="text-center mb-4">Admin Login</h3>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['auth_error'])): ?>
                        <div class="alert alert-warning">
                            <?php 
                            echo $_SESSION['auth_error']; 
                            unset($_SESSION['auth_error']); // Clear the message
                            ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="username_or_email" class="form-label">Username or Email</label>
                            <input type="text" class="form-control" id="username_or_email" name="username_or_email" required placeholder="Enter username or email">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Enter password">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <a href="../index.php" class="text-decoration-none">
                            <i class="fas fa-arrow-left me-1"></i> Back to Website
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>