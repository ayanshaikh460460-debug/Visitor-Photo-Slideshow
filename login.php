<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php'; require_once __DIR__ . '/../includes/session.php';
if (admin_is_logged_in()) { header('Location: dashboard.php'); exit; }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!verify_csrf_token($_POST['csrf_token']??null)) $error='Invalid request. Refresh and try again.';
 else { $q=$pdo->prepare("SELECT admin_id,full_name,password_hash FROM admins WHERE email=:email AND account_status='active' LIMIT 1"); $q->execute(['email'=>strtolower(trim($_POST['email']??''))]); $a=$q->fetch();
  if ($a && password_verify($_POST['password']??'', $a['password_hash'])) { session_regenerate_id(true); $_SESSION['admin_id']=(int)$a['admin_id']; $_SESSION['admin_name']=$a['full_name']; $_SESSION['user_type']='admin'; header('Location: dashboard.php'); exit; } $error='Invalid email or password.';
 }
}
function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login</title><link rel="stylesheet" href="../assets/css/rewards.css"></head><body><main class="panel narrow"><h1>Admin Login</h1><?php if($error):?><p class="error"><?=e($error)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" required></label><button>Login</button></form><p><a href="setup.php">First-time admin setup</a></p></main></body></html>
