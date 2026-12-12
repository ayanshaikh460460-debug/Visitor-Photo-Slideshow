<?php
require_once __DIR__ . '/../includes/session.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['user_type']);
session_regenerate_id(true);
header('Location: login.php'); exit;
