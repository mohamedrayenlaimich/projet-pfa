<?php
require_once '../../includes/auth.php';
if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit();
}
redirectToDashboard();
