<?php
include('includes/head.php');
include('includes/db_connect.php');

$error = '';
$success = '';

// Handle signup form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
    $user_type = sanitizeInput($_POST['user_type'] ?? 'normal');
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = sanitizeInput($_POST['full_name']);
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $student_id = sanitizeInput($_POST['student_id'] ?? '');
    
    // Set username based on user type
    if ($user_type == 'student') {
        $username = $student_id; // Use student ID as username for students
    } else {
        $username = sanitizeInput($_POST['username']);
    }
    
    // Validate inputs
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        $error = "All required fields must be filled out";
    } elseif ($password != $confirm_password) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long";
    } elseif ($user_type == 'student' && empty($student_id)) {
        $error = "Student ID is required for student accounts";
    } else {
        // Check if username or email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        $result = $stmt->fetchAll();
        
        if (count($result) > 0) {
            $error = "Username or email already exists";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Set the role based on user type
            $role = ($user_type == 'student') ? 'student' : 'normal';
            
            // Insert user into database with appropriate role
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$username, $email, $hashed_password, $full_name, $phone, $role])) {
                $success = "Account created successfully. You can now log in.";
            } else {
                $error = "Error creating account";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Campus Dining Hub</title>
    <?php include 'includes/head.php'; ?>
    <style>
        /* .signup-container {
            max-width: 700px;
            margin: 100px auto 50px;
        } */
        .user-type-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }
        .user-type-card {
            flex: 1;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .user-type-card:hover {
            border-color: #dc3545;
            transform: translateY(-5px);
        }
        .user-type-card.selected {
            border-color: #dc3545;
            background-color: rgba(220, 53, 69, 0.05);
        }
        .user-type-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #dc3545;
        }
        .form-section {
            display: none;
        }
        .form-section.active {
            display: block;
        }
        .form-icon {
            font-size: 1.5rem;
            color: #dc3545;
            margin-bottom: 5px;
        }
        .steps-indicator {
            display: flex;
            margin-bottom: 30px;
        }
        .step {
            flex: 1;
            text-align: center;
            padding: 10px;
            position: relative;
        }
        .step::after {
            content: '';
            position: absolute;
            top: 50%;
            right: 0;
            width: 100%;
            height: 2px;
            background-color: #e9ecef;
            z-index: -1;
        }
        .step:last-child::after {
            display: none;
        }
        .step-number {
            display: inline-block;
            width: 30px;
            height: 30px;
            line-height: 30px;
            border-radius: 50%;
            background-color: #e9ecef;
            color: #6c757d;
            margin-bottom: 5px;
        }
        .step.active .step-number, .step.completed .step-number {
            background-color: #dc3545;
            color: white;
        }
        .step.completed .step-number {
            content: '✓';
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>

    <section class="auth-section">
    <div class="container">
            <div class="card shadow">
            <div class="card-header bg-danger text-white py-3">
                <h3 class="mb-0 text-center">Create Your Account</h3>
                <p class="text-center mb-0">Join Campus Dining Hub today and enjoy exclusive benefits</p>
                </div>
            <div class="card-body p-4">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <?php echo $success; ?>
                        <div class="mt-3">
                            <a href="login.php" class="btn btn-danger">Login Now</a>
                        </div>
                    </div>
                <?php else: ?>
                    <form method="POST" action="" id="signup-form">
                        <div class="form-section active" id="step1">
                            <h4 class="text-center mb-4">Who are you?</h4>
                            <div class="user-type-selector">
                                <div class="user-type-card" data-type="student">
                                    <div class="user-type-icon">
                                        <i class="fas fa-user-graduate"></i>
                                    </div>
                                    <h5>Student</h5>
                                    <p class="text-muted small">I am a current student on campus</p>
                                    <small class="text-danger">Requires Student ID verification</small>
                                </div>
                                <div class="user-type-card" data-type="normal">
                                    <div class="user-type-icon">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <h5>Visitor / Outsider</h5>
                                    <p class="text-muted small">I am visiting or not a student</p>
                                    <small class="text-success">No ID verification required</small>
                                </div>
                            </div>
                            <input type="hidden" name="user_type" id="user_type" value="normal">
                            <div class="d-grid gap-2 mt-4">
                                <button type="button" id="next-step" class="btn btn-danger btn-lg">Continue <i class="fas fa-arrow-right ms-2"></i></button>
                            </div>
                        </div>

                        <div class="form-section" id="step2">
                            <h4 class="text-center mb-4">Your Account Details</h4>
                        <div class="row">
                                <div class="col-md-6 mb-3" id="username-container">
                                    <label for="username" class="form-label">Username*</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-at"></i></span>
                                <input type="text" class="form-control" id="username" name="username" required>
                                    </div>
                                    <small class="text-muted">Choose a unique username</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email Address*</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name*</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" class="form-control" id="full_name" name="full_name" required>
                        </div>
                            </div>

                            <div class="mb-3" id="student-id-container" style="display:none;">
                                <label for="student_id" class="form-label">Student ID*</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                    <input type="text" class="form-control" id="student_id" name="student_id">
                            </div>
                                <small class="text-muted">Required for student accounts. Your Student ID will be used as your username.</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                            <input type="tel" class="form-control" id="phone" name="phone">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">Password*</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                    <small class="text-muted">At least 6 characters</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password*</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>
                        </div>
                        
                            <div class="d-flex justify-content-between">
                                <button type="button" id="prev-step" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i> Back</button>
                                <button type="submit" name="signup" class="btn btn-danger">Create Account <i class="fas fa-user-plus ms-2"></i></button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
                </div>
            <div class="card-footer text-center py-3">
                    <p class="mb-0">Already have an account? <a href="login.php" class="text-danger">Login here</a></p>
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
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const userTypeCards = document.querySelectorAll('.user-type-card');
        const userTypeInput = document.getElementById('user_type');
        const studentIdContainer = document.getElementById('student-id-container');
        const studentIdInput = document.getElementById('student_id');
        const usernameContainer = document.getElementById('username-container');
        const usernameInput = document.getElementById('username');
        const nextStepBtn = document.getElementById('next-step');
        const prevStepBtn = document.getElementById('prev-step');
        const step1 = document.getElementById('step1');
        const step2 = document.getElementById('step2');
        
        // Initialize user type selection
        userTypeCards.forEach(card => {
            card.addEventListener('click', function() {
                // Remove selected class from all cards
                userTypeCards.forEach(c => c.classList.remove('selected'));
                
                // Add selected class to clicked card
                this.classList.add('selected');
                
                // Set the user type input value
                const userType = this.getAttribute('data-type');
                userTypeInput.value = userType;
                
                // Show/hide fields based on selection
                if (userType === 'student') {
                    studentIdContainer.style.display = 'block';
                    studentIdInput.setAttribute('required', 'required');
                    // Hide username field for students as Student ID will be used as username
                    usernameContainer.style.display = 'none';
                    usernameInput.removeAttribute('required');
                } else {
                    studentIdContainer.style.display = 'none';
                    studentIdInput.removeAttribute('required');
                    // Show username field for visitors
                    usernameContainer.style.display = 'block';
                    usernameInput.setAttribute('required', 'required');
                }
            });
        });
        
        // Next step button handler
        nextStepBtn.addEventListener('click', function() {
            if (userTypeInput.value) {
                step1.classList.remove('active');
                step2.classList.add('active');
            } else {
                alert('Please select your user type');
            }
        });
        
        // Previous step button handler
        prevStepBtn.addEventListener('click', function() {
            step2.classList.remove('active');
            step1.classList.add('active');
        });
    });
    </script>
</body>
</html> 