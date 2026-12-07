<?php
require_once __DIR__ . '/includes/functions.php';
if (!empty($_SESSION['user'])) log_activity('logout', 'auth', 'User logged out');
$_SESSION = []; session_destroy();
header('Location: ' . BASE_URL . 'login.php');
