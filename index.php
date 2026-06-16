<?php
require_once __DIR__ . '/includes/auth.php';
if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/' . currentRole() . '/dashboard.php');
} else {
    header('Location: ' . APP_URL . '/login.php');
}
exit;
