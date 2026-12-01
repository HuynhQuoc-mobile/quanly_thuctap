<?php
// logout.php - Đăng xuất (FR-05)
require_once __DIR__ . '/config/database.php';

session_unset();
session_destroy();

header('Location: ' . BASE_URL . 'login.php');
exit;


