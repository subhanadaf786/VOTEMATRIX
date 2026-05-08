<?php
require_once '../includes/db.php';
if(!isset($_SESSION['admin_id'])){header("Location: login.php");exit();}
$logs=mysqli_query($conn,"SELECT * FROM admin_logs ORDER BY created_at DESC LIMIT 100");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Logs — VoteMatrix</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php"><div class="brand-icon">⚙️</div><div class="brand-text"><div class="brand-name">VoteMatrix</div><div class="brand-sub">AI &amp; DS · JJ Magdum</div></div></a>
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
        <li><a href="audit_log.php"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="logs.php" class="active"><span class="nav-icon">📝</span> Admin Logs</a></li>
        <li><a href="settings.php"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
</div>
<div class="sidebar-content">
    <div class="page-header"><div class="page-title">📝 Admin Activity Logs</div><div class="page-subtitle">Complete record of all admin and system actions</div></div>

    <div class="card">
        <div class="card-header">Activity Log</div>
        <div class="activity-feed">
            <?php $count=0; while($log=mysqli_fetch_assoc($logs)): $count++;
            $icon='📝';
            if(strpos($log['action'],'VOTE')!==false)$icon='🗳️';
            elseif(strpos($log['action'],'ELECTION')!==false)$icon='🗳️';
            elseif(strpos($log['action'],'ADD_VOTER')!==false)$icon='👤';
            elseif(strpos($log['action'],'ADD_CANDIDATE')!==false)$icon='🏆';
            elseif(strpos($log['action'],'DELETE')!==false)$icon='🗑️';
            elseif(strpos($log['action'],'LOGIN')!==false)$icon='🔐';
            ?>
            <div class="activity-item">
                <div style="font-size:1.2rem;"><?=$icon?></div>
                <div class="activity-text">
                    <strong><?=htmlspecialchars($log['admin_name'])?></strong>
                    — <?=htmlspecialchars(str_replace('_',' ',strtolower($log['action'])))?>
                    <?php if($log['details']): ?><br><span style="font-size:0.8rem;color:var(--gray-400);"><?=htmlspecialchars($log['details'])?></span><?php endif; ?>
                </div>
                <div class="activity-time"><?=date('d M, H:i',strtotime($log['created_at']))?></div>
            </div>
            <?php endwhile; ?>
            <?php if($count===0): ?>
            <div style="text-align:center;padding:2rem;color:var(--gray-400);">No activity logged yet.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>
<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
