<?php
require_once 'includes/db.php';
if (isset($_SESSION['voter_id'])) { header("Location: vote.php"); exit(); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $voter_id = trim($_POST['voter_id']);
    $password = trim($_POST['password']);
    if (empty($voter_id) || empty($password)) {
        $error = "Please enter both Voter ID and password.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM voters WHERE voter_id = ?");
        mysqli_stmt_bind_param($stmt, "s", $voter_id);
        mysqli_stmt_execute($stmt);
        $voter = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($voter && password_verify($password, $voter['password'])) {
            $_SESSION['voter_id']   = $voter['id'];
            $_SESSION['voter_name'] = $voter['full_name'];
            $_SESSION['voter_uid']  = $voter['voter_id'];
            header("Location: vote.php"); exit();
        } else {
            $error = "Invalid Voter ID or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VoteMatrix — Voter Login</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-bg">
        <div class="login-grid-bg"></div>
    </div>

    <div class="login-card">
        <div class="login-logo">
            <div class="login-emblem">🗳️</div>
            <h2>VoteMatrix</h2>
            <div class="login-college">
                J J Magdum College of Engineering<br>
                Department of AI &amp; Data Science
            </div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger">
            <span>⚠️</span> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label class="form-label">Voter ID</label>
                <input type="text" name="voter_id" class="form-control"
                       placeholder="Enter your Voter ID (e.g. V001)"
                       value="<?= isset($_POST['voter_id']) ? htmlspecialchars($_POST['voter_id']) : '' ?>"
                       required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:0.5rem;">
                Login &amp; Cast Your Vote →
            </button>
        </form>

        <div style="display:flex; justify-content:center; gap:18px; margin-top:1.1rem; font-size:0.82rem;">
            <a href="register.php" style="color:var(--purple); text-decoration:none; font-weight:600;">New Voter? Register</a>
            <a href="results.php" style="color:var(--slate); text-decoration:none;">Live Results</a>
            <a href="verify.php" style="color:var(--slate); text-decoration:none;">Verify Vote</a>
        </div>

        <div class="login-demo">
            🔐 Demo — Voter ID: <strong>V001</strong> · Password: <strong>password</strong>
        </div>

        <div style="text-align:center; margin-top:1rem; font-size:0.72rem; color:var(--slate);">
            🛡️ 256-bit encrypted &nbsp;·&nbsp; One vote per citizen &nbsp;·&nbsp; Tamper-proof audit trail
        </div>

        <div style="text-align:center; margin-top:0.875rem;">
            <a href="admin/login.php" style="font-size:0.72rem; color:var(--slate); text-decoration:none; opacity:0.7;">VoteMatrix Admin →</a>
        </div>

        <div class="login-copyright">
            © 2025 VoteMatrix · Developed by Subhan Nadaf · All rights reserved
        </div>
    </div>
</div>
</body>
</html>
