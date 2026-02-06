<?php
/**
 * Landing / Redirect Page
 */

require_once 'config/config.php';
require_once 'includes/auth.php';

// Redirect to appropriate dashboard if logged in
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    if ($role === 'learner') {
        $redirect = '/care-workers-lms/learner/dashboard.php';
    } elseif ($role === 'admin') {
        $redirect = '/care-workers-lms/admin/dashboard.php';
    } elseif ($role === 'assessor') {
        $redirect = '/care-workers-lms/assessor/dashboard.php';
    } else {
        $redirect = '/care-workers-lms/login.php';
    }
    header("Location: $redirect");
    exit;
}

// Otherwise, redirect to login
header('Location: /care-workers-lms/login.php');
exit;
