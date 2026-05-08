<?php
require_once '../includes/db.php';
if (isset($_SESSION['admin_id'])) { header("Location: dashboard.php"); exit(); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $stmt = mysqli_prepare($conn, "SELECT * FROM admin WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_name'] = $admin['username'];
        header("Location: dashboard.php"); exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VoteMatrix — Admin Login</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="admin-login-wrap">
    <div class="login-bg">
        <div class="login-grid-bg"></div>
    </div>

    <div class="login-card" style="border-top:3px solid var(--purple);">
        <div class="login-logo">
            <div class="login-emblem" style="background:var(--brand-dark); border:2px solid rgba(83,58,253,0.4);">⚙️</div>
            <h2>VoteMatrix Admin</h2>
            <div class="login-college">
                VoteMatrix Control Center<br>
                J J Magdum College of Engineering
            </div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><span>⚠️</span> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="admin" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:0.5rem;">
                Login to VoteMatrix Admin →
            </button>
        </form>

        <div class="login-demo">
            👤 Username: <strong>admin</strong> · Password: <strong>password</strong>
        </div>

        <div style="text-align:center; margin-top:1rem;">
            <a href="../index.php" style="font-size:0.78rem; color:var(--slate); text-decoration:none;">← Back to Voter Login</a>
        </div>

        <div class="login-copyright">
            © 2025 VoteMatrix · Developed by Subhan Nadaf · All rights reserved
        </div>
    </div>
</div>
</body>
</html>
