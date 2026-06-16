<?php
// ============================================================
// includes/auth.php – Authentication & Session Helpers
// ============================================================
require_once __DIR__ . '/db.php';  // db.php requires config.php which starts session

function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

function requireLogin(string $role = ''): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
    if ($role && $_SESSION['role'] !== $role) {
        header('Location: ' . APP_URL . '/login.php?error=access_denied');
        exit;
    }
}

function currentUser(): array {
    return $_SESSION['user'] ?? [];
}

function currentUserId(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function currentRole(): string {
    return $_SESSION['role'] ?? '';
}

function login(string $username, string $password): bool {
    $pdo  = db();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active' LIMIT 1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['user']      = $user;
        $_SESSION['logged_in'] = true;

        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
        logAudit($user['id'], 'login', 'users', $user['id'], 'User logged in');
        return true;
    }
    return false;
}

function logout(): void {
    if (isLoggedIn()) {
        logAudit(currentUserId(), 'logout', 'users', currentUserId(), 'User logged out');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: ' . APP_URL . '/login.php?msg=logged_out');
    exit;
}

function logAudit(int $userId, string $action, string $table = '', int $recordId = 0, string $details = ''): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        db()->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, details, ip_address) VALUES (?,?,?,?,?,?)")
             ->execute([$userId, $action, $table, $recordId ?: null, $details, $ip]);
    } catch (Exception $e) { /* silent */ }
}

function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}
