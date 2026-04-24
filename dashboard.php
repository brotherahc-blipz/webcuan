<?php
require_once 'config.php';

if(!isset($_SESSION['login'])){
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>
<style>
body{background:#020617;color:#fff;font-family:sans-serif;text-align:center}
a{color:#6366f1}
</style>
</head>
<body>

<h1>Dashboard AI</h1>
<p>Login berhasil 🎉</p>

<a href="logout.php">Logout</a>

</body>
</html>