<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html>
<head>
<title>Login</title>
<style>
body{background:#020617;color:#fff;font-family:sans-serif;display:flex;justify-content:center;align-items:center;height:100vh}
.box{background:#111;padding:30px;border-radius:10px;width:300px}
input,button{width:100%;padding:10px;margin:5px 0}
button{background:#6366f1;color:#fff;border:none}
</style>
</head>
<body>

<div class="box">
<h3>Login</h3>

<?php
$error='';
if($_SERVER['REQUEST_METHOD']=='POST'){
    $u=$_POST['username'];
    $p=$_POST['password'];

    $stmt=$pdo->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$u]);
    $user=$stmt->fetch();

    if($user && password_verify($p,$user['password'])){
        $_SESSION['login']=true;
        header("Location: dashboard.php");
        exit;
    } else {
        $error="Login gagal";
    }
}
?>

<p style="color:red"><?= $error ?></p>

<form method="POST">
<input name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>
<button>Login</button>
</form>

</div>
</body>
</html>