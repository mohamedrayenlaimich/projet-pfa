<?php
require_once '../../includes/auth.php';
session_destroy();
header('Location: ' . BASE_URL . '/pages/auth/login.php');
exit();
