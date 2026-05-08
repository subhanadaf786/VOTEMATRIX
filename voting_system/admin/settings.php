<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$msg = ''; $msg_type = '';

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current  = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm  = $_POST['confirm_password'];

    $admin = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM admin WHERE id=".$_SESSION['admin_id']));

    if (!password_verify($current, $admin['password'])) {
        $msg = "Current password is incorrect."; $msg_type = "danger";
    } elseif (strlen($new_pass) < 6) {
        $msg = "New password must be at least 6 characters."; $msg_type = "danger";
    } elseif ($new_pass !== $confirm) {
        $msg = "Passwords do not match."; $msg_type = "danger";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE admin SET password='$hashed' WHERE id=".$_SESSION['admin_id']);
        $msg = "Password changed successfully!"; $msg_type = "success";
    }
}

// Reset ALL votes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_all_votes'])) {
    $confirm_word = trim($_POST['confirm_word']);
    if ($confirm_word === 'RESET') {
        mysqli_query($conn, "UPDATE candidates SET votes = 0");
        mysqli_query($conn, "UPDATE voters SET has_voted = 0, voted_for = NULL, voted_at = NULL");
        mysqli_query($conn, "DELETE FROM votes");
        $msg = "All votes have been reset successfully."; $msg_type = "success";
    } else {
        $msg = "Incorrect confirmation word. Type RESET to confirm."; $msg_type = "danger";
    }
}

// Add new admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $new_user = trim($_POST['new_username']);
    $new_pw   = trim($_POST['new_admin_password']);
    if (strlen($new_user) < 3 || strlen($new_pw) < 6) {
        $msg = "Username must be 3+ chars, password 6+ chars."; $msg_type = "danger";
    } else {
        $check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM admin WHERE username='".mysqli_real_escape_string($conn,$new_user)."'"));
        if ($check) {
            $msg = "Username already exists."; $msg_type = "danger";
        } else {
            $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO admin (username, password) VALUES (?,?)");
            mysqli_stmt_bind_param($stmt, "ss", $new_user, $hashed);
            mysqli_stmt_execute($stmt);
            $msg = "Admin account '$new_user' created!"; $msg_type = "success";
        }
    }
}

$admins = mysqli_query($conn, "SELECT id, username, created_at FROM admin ORDER BY id ASC");

// Summary stats for the danger zone
$total_votes_s = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as c FROM candidates"))['c'] ?? 0;
$voted_voters  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM voters WHERE has_voted=1"))['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings - VoteMatrix Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php"><div class="icon">⚙️</div> VoteMatrix Admin</a>
    <ul class="navbar-nav">
        <li><a href="../results.php" class="nav-link" target="_blank">🌐 Public Site</a></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<div class="admin-layout">
    <div class="sidebar">
        <ul class="sidebar-nav">
            <li><a href="dashboard.php">📊 Dashboard</a></li>
            <li><a href="elections.php">🗳️ Elections</a></li>
            <li><a href="candidates.php">👤 Candidates</a></li>
            <li><a href="voters.php">📋 Voters</a></li>
            <li><a href="results.php">📈 Results</a></li>
            <li><a href="audit_log.php">🔍 Audit Log</a></li>
            <li><a href="settings.php" class="active">⚙️ Settings</a></li>
        </ul>
    </div>

    <div class="sidebar-content">
        <div class="page-header">
            <div class="page-title">Settings</div>
            <div class="page-subtitle">Admin account and system configuration</div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">

            <!-- Change Password -->
            <div class="card">
                <div class="card-header">🔒 Change Password</div>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required placeholder="Min. 6 characters">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required placeholder="Repeat new password">
                    </div>
                    <button type="submit" name="change_password" class="btn btn-primary">Update Password</button>
                </form>
            </div>

            <!-- Admin Accounts -->
            <div class="card">
                <div class="card-header">👥 Admin Accounts</div>
                <div style="margin-bottom:1rem;">
                    <?php while ($adm = mysqli_fetch_assoc($admins)): ?>
                    <div style="display:flex; align-items:center; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--gray-100);">
                        <div>
                            <span style="font-weight:500;"><?= htmlspecialchars($adm['username']) ?></span>
                            <?php if ($adm['id'] == $_SESSION['admin_id']): ?>
                                <span class="badge badge-primary" style="margin-left:6px;">You</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:0.78rem; color:var(--gray-400);">Since <?= date('M Y', strtotime($adm['created_at'])) ?></div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <div style="font-size:0.85rem; font-weight:500; color:var(--gray-700); margin-bottom:10px;">Add New Admin</div>
                <form method="POST">
                    <div style="display:flex; gap:8px; margin-bottom:8px;">
                        <input type="text" name="new_username" class="form-control" placeholder="Username" required>
                        <input type="text" name="new_admin_password" class="form-control" placeholder="Password" required>
                    </div>
                    <button type="submit" name="add_admin" class="btn btn-outline btn-sm">➕ Add Admin</button>
                </form>
            </div>
        </div>

        <!-- Quick Info -->
        <div class="card">
            <div class="card-header">📊 System Overview</div>
            <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:1rem;">
                <?php
                $total_v  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters"))['c'];
                $total_c  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM candidates"))['c'];
                $total_e  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM elections"))['c'];
                $open_e   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM elections WHERE status='open'"))['c'];
                ?>
                <div class="stat-card"><div class="stat-label">Total Voters</div><div class="stat-value"><?= $total_v ?></div></div>
                <div class="stat-card"><div class="stat-label">Votes Cast</div><div class="stat-value"><?= $total_votes_s ?></div></div>
                <div class="stat-card"><div class="stat-label">Candidates</div><div class="stat-value"><?= $total_c ?></div></div>
                <div class="stat-card"><div class="stat-label">Open Elections</div><div class="stat-value"><?= $open_e ?>/<?= $total_e ?></div></div>
            </div>
        </div>

        <!-- Danger Zone -->
        <div class="card" style="border:1px solid #fca5a5;">
            <div class="card-header" style="color:#c81e1e; border-bottom-color:#fee2e2;">
                ⚠️ Danger Zone
            </div>
            <div class="alert alert-danger" style="margin-bottom:1rem;">
                Warning: Resetting votes is <strong>permanent and irreversible</strong>. This will clear
                <strong><?= $total_votes_s ?> votes</strong> from <strong><?= $voted_voters ?> voters</strong>.
            </div>
            <form method="POST" onsubmit="return confirm('This will permanently delete ALL votes. Are you absolutely sure?');">
                <div style="display:flex; gap:10px; align-items:flex-end;">
                    <div style="flex:1;">
                        <label class="form-label">Type <code>RESET</code> to confirm</label>
                        <input type="text" name="confirm_word" class="form-control" placeholder="Type RESET here" autocomplete="off">
                    </div>
                    <button type="submit" name="reset_all_votes" class="btn btn-danger">Reset All Votes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
