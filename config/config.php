<?php
/**
 * Application Configuration
 */

// Application settings
define('APP_NAME', 'Joyce Learning and Assessment Portal');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'https://joyce-learning-portal.ct.ws/');

// Session settings
define('SESSION_LIFETIME', 3600); // 1 hour in seconds
define('SESSION_NAME', 'care_lms_session');

// Security settings
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes

// File upload settings
define('UPLOAD_MAX_SIZE', 10485760); // 10MB in bytes
define('ALLOWED_FILE_TYPES', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// Pagination settings
define('ITEMS_PER_PAGE', 20);

// Timezone
date_default_timezone_set('Europe/London');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', '1'); // Change to '0' in production

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
