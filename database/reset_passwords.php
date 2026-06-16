<?php
/**
 * reset_passwords.php
 * Run this ONCE via browser: http://localhost/SmartHealthInsurance/database/reset_passwords.php
 * Then DELETE this file immediately after.
 * 
 * This sets all user passwords to: Password@123
 */
require_once __DIR__ . '/../includes/db.php';
$hash = password_hash('Password@123', PASSWORD_DEFAULT);
$rows = db()->prepare("UPDATE users SET password_hash = ?");
$rows->execute([$hash]);
echo '<h2 style="font-family:sans-serif;color:green">✓ All passwords reset to: <code>Password@123</code></h2>';
echo '<p style="font-family:sans-serif">Hash used: <code>' . htmlspecialchars($hash) . '</code></p>';
echo '<p style="font-family:sans-serif;color:red"><strong>⚠ DELETE this file now!</strong></p>';
?>
