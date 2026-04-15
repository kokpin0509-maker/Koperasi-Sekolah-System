<?php
/**
 * Register Page
 * Koperasi Sekolah System
 */

require_once 'config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    header("Location: {$role}/dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'student';
    
    // Validation
    if (empty($username) || empty($full_name) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Password do not match!';
    } elseif (!in_array($role, ['student', 'teacher', 'admin'])) {
        $error = 'Invalid role selected.';
    } else {
        $pdo = getPDOConnection();
        
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        
        if ($stmt->fetch()) {
            $error = 'Username already exists.';
        } else {
            // Create user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role, status) VALUES (?, ?, ?, ?, 'active')");
            
            if ($stmt->execute([$username, $hashed_password, $full_name, $role])) {
                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = 'An error occurred. Please try again.';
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
    <title>Register - School Cooperative</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 15px;
        }
        
        .toast-container {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
        }
        
        .toast-message {
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }
        
        .toast-error {
            background: #dc3545;
            color: #ffffff;
        }
        
        .toast-success {
            background: #198754;
            color: #ffffff;
        }
        
        .register-container {
            width: 100%;
            max-width: 450px;
        }
        
        .register-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        
        .register-header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            padding: 30px 25px;
            text-align: center;
            color: #ffffff;
        }
        
        .register-header .logo {
            width: 65px;
            height: 65px;
            background: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
        }
        
        .register-header .logo i {
            font-size: 32px;
            color: #11998e;
        }
        
        .register-header h1 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .register-header p {
            opacity: 0.9;
            font-size: 13px;
        }
        
        .register-body {
            padding: 25px;
        }
        
        .form-floating {
            margin-bottom: 15px;
        }
        
        .form-floating .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            height: 52px;
            font-size: 14px;
            padding-right: 45px;
        }
        
        .form-floating .form-control:focus {
            border-color: #11998e;
            box-shadow: none;
        }
        
        .form-floating label {
            color: #666666;
            font-size: 14px;
        }
        
        .password-wrapper {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #11998e;
            cursor: pointer;
            font-size: 16px;
            padding: 5px;
            z-index: 10;
        }
        
        .password-toggle:hover {
            color: #0d7d71;
        }
        
        .btn-register {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            border: none;
            border-radius: 10px;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-register:hover {
            background: linear-gradient(135deg, #0d7d71 0%, #2bc466 100%);
        }
        
        .login-link {
            text-align: center;
            margin-top: 18px;
            padding-top: 18px;
            border-top: 1px solid #e0e0e0;
        }
        
        .login-link p {
            color: #666666;
            margin: 0;
            font-size: 14px;
        }
        
        .login-link a {
            color: #11998e;
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .role-label {
            font-size: 13px;
            color: #666666;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .role-selection {
            display: flex;
            gap: 10px;
            margin-bottom: 18px;
        }
        
        .role-option {
            flex: 1;
            padding: 12px;
            text-align: center;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            background: #ffffff;
        }
        
        .role-option:hover {
            border-color: #11998e;
        }
        
        .role-option.active {
            border-color: #11998e;
            background: rgba(17, 153, 142, 0.1);
        }
        
        .role-option input {
            display: none;
        }
        
        .role-option i {
            font-size: 24px;
            display: block;
            margin-bottom: 6px;
            color: #11998e;
        }
        
        .role-option span {
            font-size: 12px;
            font-weight: 600;
            color: #333333;
        }
    </style>
</head>
<body>
    <?php if ($error): ?>
    <div class="toast-container">
        <div class="toast-message toast-error" id="toastMessage">
            <i class="bi bi-exclamation-circle"></i>
            <span><?php echo $error; ?></span>
        </div>
    </div>
    <?php endif; ?>

    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <div class="logo">
                    <i class="bi bi-person-plus"></i>
                </div>
                <h1>Create New Account</h1>
                <p>Please fill in your information</p>
            </div>
            
            <div class="register-body">
                <form method="POST" action="">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="username" name="username" 
                               placeholder="Username" required
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        <label for="username"><i class="bi bi-person me-2"></i>Username</label>
                    </div>
                    
                    <div class="form-floating">
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               placeholder="Full Name" required
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                        <label for="full_name"><i class="bi bi-person-badge me-2"></i>Full Name</label>
                    </div>
                    
                    <div class="form-floating password-wrapper">
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Password" required>
                        <label for="password"><i class="bi bi-lock me-2"></i>Password</label>
                        <button type="button" class="password-toggle" id="togglePassword">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    
                    <div class="form-floating password-wrapper">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               placeholder="Confirm Password" required>
                        <label for="confirm_password"><i class="bi bi-lock-fill me-2"></i>Confirm Password</label>
                        <button type="button" class="password-toggle" id="toggleConfirmPassword">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    
                    <div class="role-label"><i class="bi bi-person-gear me-1"></i>Select Role</div>
                    <div class="role-selection">
                        <label class="role-option active" id="role-student">
                            <input type="radio" name="role" value="student" checked>
                            <i class="bi bi-mortarboard"></i>
                            <span>Student</span>
                        </label>
                        <label class="role-option" id="role-teacher">
                            <input type="radio" name="role" value="teacher">
                            <i class="bi bi-person-badge"></i>
                            <span>Teacher</span>
                        </label>
                        <label class="role-option" id="role-admin">
                            <input type="radio" name="role" value="admin">
                            <i class="bi bi-shield-check"></i>
                            <span>Admin</span>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn-register">
                        <i class="bi bi-person-plus me-2"></i>Register Now
                    </button>
                </form>
                
                <div class="login-link">
                    <p>Already have an account? <a href="login.php">Login</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Role selection
        document.querySelectorAll('.role-option').forEach(function(option) {
            option.addEventListener('click', function() {
                document.querySelectorAll('.role-option').forEach(function(o) {
                    o.classList.remove('active');
                });
                this.classList.add('active');
            });
        });
        
        // Password toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            var input = document.getElementById('password');
            var icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
        
        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            var input = document.getElementById('confirm_password');
            var icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
        
        // Password match validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            var password = document.getElementById('password').value;
            if (this.value !== password) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Auto close toast message
        var toast = document.getElementById('toastMessage');
        if (toast) {
            setTimeout(function() {
                toast.style.display = 'none';
            }, 3000);
        }
    </script>
</body>
</html>
