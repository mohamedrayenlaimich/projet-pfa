<?php
require_once __DIR__ . '/config.php';

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/pages/auth/login.php');
        exit();
    }
}

function requireRole($roles) {
    requireLogin();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array(getUserRole(), $roles)) {
        header('Location: ' . BASE_URL . '/pages/dashboard/redirect.php');
        exit();
    }
}

function redirectToDashboard() {
    $role = getUserRole();
    switch ($role) {
        case 'admin':
            header('Location: ' . BASE_URL . '/pages/admin/dashboard.php');
            break;
        case 'coach':
            header('Location: ' . BASE_URL . '/pages/dashboard/coach.php');
            break;
        case 'nutritionniste':
            header('Location: ' . BASE_URL . '/pages/dashboard/nutritionniste.php');
            break;
        default:
            header('Location: ' . BASE_URL . '/pages/dashboard/adherent.php');
    }
    exit();
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM utilisateur WHERE idUtilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function flashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
