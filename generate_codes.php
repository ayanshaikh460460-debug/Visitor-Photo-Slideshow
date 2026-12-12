<?php
declare(strict_types=1); require_once __DIR__.'/../db.php'; require_once __DIR__.'/../includes/session.php'; require_admin_login();
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf_token($_POST['csrf_token']??null)){http_response_code(400);exit('Invalid request.');}
$productId=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT); $quantity=filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT);
if(!$productId||!$quantity||$quantity<1||$quantity>500){$_SESSION['flash_error']='Select a product and enter quantity from 1 to 500.';header('Location: dashboard.php');exit;}
$q=$pdo->prepare('SELECT product_id,points_per_box FROM products WHERE product_id=:id AND is_active=1');$q->execute(['id'=>$productId]);$product=$q->fetch();
if(!$product){$_SESSION['flash_error']='Selected product is not active.';header('Location: dashboard.php');exit;}
$generated=[];
try{$pdo->beginTransaction();$insert=$pdo->prepare('INSERT INTO reward_codes(product_id,code_hash,code_hint,points_value) VALUES(:pid,:hash,:hint,:points)');
 for($i=0;$i<$quantity;$i++){$attempt=0;do{$raw=strtoupper(bin2hex(random_bytes(8)));$code=implode('-',str_split($raw,4));$hash=hash('sha256',$raw);$attempt++;try{$insert->execute(['pid'=>$productId,'hash'=>$hash,'hint'=>substr($raw,-4),'points'=>(int)$product['points_per_box']]);$ok=true;}catch(PDOException $e){if($e->getCode()==='23000'&&$attempt<5)$ok=false;else throw $e;}}while(!$ok);$generated[]=$code;}
 $pdo->commit();$_SESSION['generated_codes']=$generated;
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Reward code generation failed: '.$e->getMessage());$_SESSION['flash_error']='Codes could not be generated. Please try again.';}
header('Location: dashboard.php');exit;
