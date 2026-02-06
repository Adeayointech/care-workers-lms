<?php
/**
 * Registration Page
 */

require_once 'config/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    $redirect = ($role === 'learner') ? '/care-workers-lms/learner/dashboard.php' : '/care-workers-lms/assessor/dashboard.php';
    header("Location: $redirect");
    exit;
}

$error = '';
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitize($_POST['first_name'] ?? '');
    $lastName = sanitize($_POST['last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif (!isValidEmail($email)) {
        $error = 'Invalid email address';
    } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
        $error = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } else {
        $db = db();

        // Check if email already exists
        $existingUser = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);

        if ($existingUser) {
            $error = 'Email address already registered';
        } else {
            try {
                // Create user account only (no enrollment)
                $passwordHash = hashPassword($password);
                $db->query(
                    "INSERT INTO users (email, password_hash, first_name, last_name, role, is_active)
                     VALUES (?, ?, ?, ?, 'learner', 1)",
                    [$email, $passwordHash, $firstName, $lastName]
                );

                $userId = $db->lastInsertId();

                logAudit($userId, 'user_registration', 'user', $userId, "New user registered: $email");

                $success = 'Registration successful! Please login to select your course.';

            } catch (Exception $e) {
                error_log('Registration error: ' . $e->getMessage());
                $error = 'Registration failed. Please try again.';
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
    <title>Register - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body class="login-page">
    <div class="login-container" style="max-width: 500px;">
        <div class="login-card">
            <div class="login-header">
                <h1><?php echo APP_NAME; ?></h1>
                <p>Create your account</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo escape($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo escape($success); ?>
                    <br><br>
                    <a href="login.php" class="btn btn-primary btn-block">Go to Login</a>
                </div>
            <?php else: ?>

            <form method="POST" action="" class="login-form">
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="<?php echo escape($_POST['first_name'] ?? ''); ?>"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="<?php echo escape($_POST['last_name'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?php echo escape($_POST['email'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password *</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        minlength="<?php echo PASSWORD_MIN_LENGTH; ?>"
                    >
                    <small class="text-muted">Minimum <?php echo PASSWORD_MIN_LENGTH; ?> characters</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Register</button>
            </form>

            <?php endif; ?>

            <div class="login-footer">
                <p>Already have an account? <a href="login.php" style="color: var(--primary-color); font-weight: 600;">Login here</a></p>
            </div>
        </div>
    </div>
</body>
</html>
