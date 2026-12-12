<?php
declare(strict_types=1); require_once __DIR__.'/../includes/session.php'; require_admin_login();
$codes=$_SESSION['generated_codes']??[]; if(!$codes){header('Location: dashboard.php');exit;}
header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="new-reward-codes.csv"');$out=fopen('php://output','w');fputcsv($out,['Reward Code']);foreach($codes as $code)fputcsv($out,[$code]);fclose($out);unset($_SESSION['generated_codes']);exit;
