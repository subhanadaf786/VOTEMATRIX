<?php
require_once 'includes/db.php';

if (isset($_SESSION['voter_id'])) {
    header("Location: vote.php");
    exit();
}

$msg = ''; $msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $voter_id  = strtoupper(trim($_POST['voter_id']));
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $password  = trim($_POST['password']);
    $confirm   = trim($_POST['confirm_password']);

    if (!preg_match('/^[A-Z0-9]{3,10}$/', $voter_id)) {
        $msg = "Voter ID must be 3-10 alphanumeric characters (e.g. V001, JOHN2025).";
        $msg_type = "danger";
    } elseif (strlen($full_name) < 3) {
        $msg = "Please enter your full name."; $msg_type = "danger";
    } elseif (strlen($password) < 6) {
        $msg = "Password must be at least 6 characters."; $msg_type = "danger";
    } elseif ($password !== $confirm) {
        $msg = "Passwords do not match."; $msg_type = "danger";
    } else {
        $check = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM voters WHERE voter_id='".mysqli_real_escape_string($conn,$voter_id)."'"));
        if ($check) {
            $msg = "This Voter ID is already registered. Try a different one."; $msg_type = "danger";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO voters (voter_id, full_name, email, password) VALUES (?,?,?,?)");
            mysqli_stmt_bind_param($stmt, "ssss", $voter_id, $full_name, $email, $hashed);
            if (mysqli_stmt_execute($stmt)) {
                $msg = "Registration successful! You can now login with your Voter ID.";
                $msg_type = "success";
            } else {
                $msg = "Registration failed. Please try again."; $msg_type = "danger";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - VoteMatrix</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-card" style="max-width:480px;">
        <div class="login-logo">
            <div class="icon">🗳️</div>
            <h2>Register to Vote</h2>
            <p>Create your voter account</p>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
            <?php if ($msg_type === 'success'): ?>
                <div style="text-align:center; margin-bottom:1rem;">
                    <a href="index.php" class="btn btn-primary">Go to Login →</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($msg_type !== 'success'): ?>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Voter ID <span style="color:var(--gray-400); font-weight:400;">(choose a unique ID, e.g. V006 or JOHN2025)</span></label>
                <input type="text" name="voter_id" class="form-control"
                       placeholder="e.g. V006" maxlength="10" required
                       value="<?= isset($_POST['voter_id']) ? htmlspecialchars(strtoupper($_POST['voter_id'])) : '' ?>"
                       style="text-transform:uppercase;">
            </div>
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="Your full name" required
                       value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email <span style="color:var(--gray-400); font-weight:400;">(optional)</span></label>
                <input type="email" name="email" class="form-control" placeholder="email@example.com"
                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Min. 6 chars" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>
        <?php endif; ?>

        <div style="text-align:center; margin-top:1.25rem; font-size:0.875rem; color:var(--gray-500);">
            Already registered? <a href="index.php" style="color:var(--primary);">Login here</a>
        </div>
    </div>
</div>
<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
