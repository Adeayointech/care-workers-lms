<?php
/**
 * Login Page
 */

require_once 'config/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    if ($role === 'learner') {
        $redirect = '/learner/dashboard.php';
    } elseif ($role === 'admin') {
        $redirect = '/admin/dashboard.php';
    } elseif ($role === 'assessor') {
        $redirect = '/assessor/dashboard.php';
    } else {
        $redirect = '/login.php';
    }
    header("Location: $redirect");
    exit;
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        $result = login($email, $password);
        
        if ($result['success']) {
            // Redirect based on role
            $role = $result['role'];
            
            if ($role === 'learner') {
                header("Location: /learner/dashboard.php");
            } elseif ($role === 'admin') {
                header("Location: /admin/dashboard.php");
            } elseif ($role === 'assessor') {
                header("Location: /assessor/dashboard.php");
            } else {
                header("Location: /login.php");
            }
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1><?php echo APP_NAME; ?></h1>
                <p>Please sign in to continue</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo escape($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="login-form">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?php echo escape($_POST['email'] ?? ''); ?>"
                        required 
                        autofocus
                        placeholder="your.email@example.com"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required
                        placeholder="Enter your password"
                    >
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </form>
            
            <div class="login-footer">
                <p>Don't have an account? <a href="register.php" style="color: var(--primary-color); font-weight: 600;">Register here</a></p>
                <div class="test-credentials">
                    <small><strong>Test Accounts:</strong></small><br>
                    <small>Learner: learner@example.com / password123</small><br>
                    <small>Assessor: assessor@example.com / password123</small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
