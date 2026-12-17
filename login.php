<?php
require __DIR__.'/config.php';
if(loggedIn()){header('Location: index.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(($_POST['user']??'')==='petugas'&&($_POST['pass']??'')==='gudangku123'){session_regenerate_id(true);$_SESSION['petugas']='Petugas Demo';header('Location: index.php');exit;}
 $error='Username atau password salah.';
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Masuk | GUDANGKU</title><link rel="stylesheet" href="style.css"></head><body class="login"><main class="loginbox"><div class="brandmark">G</div><h1>GUDANGKU</h1><p>Masuk sebagai petugas gudang.</p><form method="post"><label>Username<input name="user" autocomplete="username" required></label><label>Password<input name="pass" type="password" required></label><?php if($error):?><p class="error"><?=e($error)?></p><?php endif?><button>Masuk</button></form><small>Akun demo: petugas / gudangku123</small></main></body></html>
