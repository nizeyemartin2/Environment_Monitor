<?php
session_start();

// If already logged in, redirect
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? "";
    $password = $_POST['password'] ?? "";

    // TODO: replace with DB check if you want real user storage
    $valid_user = "admin";
    $valid_pass = "1234"; // change this!

    if ($username === $valid_user && $password === $valid_pass) {
        $_SESSION['user'] = $username;
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "❌ Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Login - Environment Monitor</title>
<style>
body {
  font-family: Arial, sans-serif; background:#f4f6fb; display:flex;
  justify-content:center; align-items:center; height:100vh; margin:0;
}
.box {
  background:#fff; padding:30px; border-radius:12px;
  box-shadow:0 2px 12px rgba(0,0,0,.1); width:300px; text-align:center;
}
h2 { margin-top:0; }
input {
  width:100%; padding:10px; margin:8px 0; border:1px solid #ccc;
  border-radius:8px; font-size:14px;
}
button {
  width:100%; padding:10px; border:none; border-radius:8px;
  background:#3498db; color:#fff; font-size:16px; cursor:pointer;
}
button:hover { background:#2980b9; }
.error { color:#e74c3c; margin-bottom:10px; }
</style>
</head>
<body>
<div class="box">
  <h2>🔐 Login</h2>
  <?php if($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
  <form method="post">
    <input type="text" name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Login</button>
  </form>
</div>
</body>
</html>
