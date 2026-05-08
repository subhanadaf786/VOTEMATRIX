<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$msg = ''; $msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_notif'])) {
    $title   = trim($_POST['title']);
    $message = trim($_POST['message']);
    $type    = $_POST['type'];
    $stmt = mysqli_prepare($conn, "INSERT INTO notifications (title, message, type) VALUES (?,?,?)");
    mysqli_stmt_bind_param($stmt, "sss", $title, $message, $type);
    mysqli_stmt_execute($stmt);
    mysqli_query($conn, "INSERT INTO admin_logs (admin_id,admin_name,action,details) VALUES ({$_SESSION['admin_id']},'".mysqli_real_escape_string($conn,$_SESSION['admin_name'])."','ADD_NOTIFICATION','Added: $title')");
    $msg = "Notification published!"; $msg_type = "success";
}

if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM notifications WHERE id=".intval($_GET['delete']));
    $msg = "Notification deleted."; $msg_type = "success";
}

if (isset($_GET['toggle'])) {
    $nid = intval($_GET['toggle']);
    $cur_status = mysqli_fetch_assoc(mysqli_query($conn,"SELECT is_active FROM notifications WHERE id=$nid"))['is_active'];
    mysqli_query($conn,"UPDATE notifications SET is_active=".($cur_status?0:1)." WHERE id=$nid");
    header("Location: notifications.php"); exit();
}

$notifs = mysqli_query($conn,"SELECT * FROM notifications ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Notifications — VoteMatrix</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php"><div class="brand-logo">🗳️</div><div><div class="brand-name">VoteMatrix</div><div class="brand-tag">Admin</div></div></a>
    <ul class="navbar-nav"><li><a href="logout.php" class="nav-link">Logout</a></li></ul>
</nav>
<div class="admin-layout">
<div class="sidebar">
    <ul class="sidebar-nav">
        <li><a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a></li>
        <li><a href="elections.php"><span class="nav-icon">🗳️</span> Elections</a></li>
        <li><a href="candidates.php"><span class="nav-icon">👤</span> Candidates</a></li>
        <li><a href="voters.php"><span class="nav-icon">📋</span> Voters</a></li>
        <li><a href="results.php"><span class="nav-icon">📈</span> Results</a></li>
        <li><a href="security.php"><span class="nav-icon">🛡️</span> Security</a></li>
        <li><a href="audit_log.php"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="notifications.php" class="active"><span class="nav-icon">🔔</span> Notifications</a></li>
        <li><a href="system-health.php"><span class="nav-icon">⚙️</span> System Health</a></li>
        <li><a href="generate-test-data.php"><span class="nav-icon">🧪</span> Test Data</a></li>
        <li><a href="report.php"><span class="nav-icon">🧾</span> Report</a></li>
        <li><a href="settings.php"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
</div>
<div class="sidebar-content">
    <div class="page-header">
        <div class="page-badge">🔔 Notifications</div>
        <div class="page-title">Notification Center</div>
        <div class="page-subtitle">Publish messages shown to voters on the login page</div>
    </div>

    <?php if ($msg): ?><div class="alert alert-<?=$msg_type?>"><span>✅</span> <?=htmlspecialchars($msg)?></div><?php endif; ?>

    <!-- Add Notification -->
    <div class="card card-purple">
        <div class="card-header">➕ Publish New Notification</div>
        <form method="POST">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="margin:0;grid-column:1/-1;">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. 🗳️ Voting Started" required>
                </div>
                <div class="form-group" style="margin:0;grid-column:1/-1;">
                    <label class="form-label">Message</label>
                    <textarea name="message" class="form-control" rows="2" placeholder="Message shown to voters..." required></textarea>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-control">
                        <option value="info">ℹ️ Info</option>
                        <option value="success">✅ Success</option>
                        <option value="warning">⚠️ Warning</option>
                        <option value="danger">🚨 Danger</option>
                    </select>
                </div>
                <div style="display:flex;align-items:flex-end;">
                    <button type="submit" name="add_notif" class="btn btn-primary">🔔 Publish</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Quick Templates -->
    <div class="card">
        <div class="card-header">⚡ Quick Templates</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php
            $templates = [
                ['🗳️ Voting Started!', 'Election is now open. Cast your vote securely.', 'success'],
                ['⏰ Voting Ending Soon', 'Only 1 hour left to cast your vote!', 'warning'],
                ['🔒 System Update', 'Brief maintenance in progress. Please wait.', 'info'],
                ['🏆 Results Announced', 'Voting has closed. Check the results page!', 'success'],
                ['⚠️ Important Notice', 'Please ensure you are using correct credentials.', 'warning'],
            ];
            foreach ($templates as $t):
            ?>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="title" value="<?= htmlspecialchars($t[0]) ?>">
                <input type="hidden" name="message" value="<?= htmlspecialchars($t[1]) ?>">
                <input type="hidden" name="type" value="<?= $t[2] ?>">
                <button type="submit" name="add_notif" class="btn btn-info btn-sm"><?= htmlspecialchars($t[0]) ?></button>
            </form>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="card">
        <div class="card-header">All Notifications</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>Title</th><th>Message</th><th>Type</th><th>Status</th><th>Created (IST)</th><th>Actions</th></tr></thead>
                <tbody>
                <?php $n=1; while($notif=mysqli_fetch_assoc($notifs)): ?>
                <tr>
                    <td><?=$n++?></td>
                    <td style="font-weight:600;color:var(--navy);"><?=htmlspecialchars($notif['title'])?></td>
                    <td style="max-width:250px;font-size:0.82rem;"><?=htmlspecialchars($notif['message'])?></td>
                    <td><span class="badge badge-<?=$notif['type']==='success'?'success':($notif['type']==='danger'?'danger':($notif['type']==='warning'?'warning':'purple'))?>"><?=ucfirst($notif['type'])?></span></td>
                    <td><span class="badge badge-<?=$notif['is_active']?'success':'slate'?>"><?=$notif['is_active']?'Active':'Hidden'?></span></td>
                    <td style="font-size:0.78rem;"><?=date('d M Y, h:i A',strtotime($notif['created_at']))?> IST</td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="?toggle=<?=$notif['id']?>" class="btn btn-ghost btn-sm"><?=$notif['is_active']?'Hide':'Show'?></a>
                            <a href="?delete=<?=$notif['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">Delete</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
<div class="copyright-bar">
    <span>VoteMatrix © 2025 <strong>Subhan Nadaf</strong> · J J Magdum College of Engineering · AI & DS</span>
</div>
</body>
</html>
