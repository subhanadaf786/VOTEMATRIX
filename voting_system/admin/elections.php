<?php
require_once '../includes/db.php';
if(!isset($_SESSION['admin_id'])){header("Location: login.php");exit();}
$msg='';$msg_type='';

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['create_election'])){
    $title=trim($_POST['title']);$desc=trim($_POST['description']);$start=$_POST['start_date'];$end=$_POST['end_date'];$status=$_POST['status'];
    $stmt=mysqli_prepare($conn,"INSERT INTO elections (title,description,start_date,end_date,status) VALUES(?,?,?,?,?)");
    mysqli_stmt_bind_param($stmt,"sssss",$title,$desc,$start,$end,$status);
    mysqli_stmt_execute($stmt);
    mysqli_query($conn,"INSERT INTO admin_logs (admin_id,admin_name,action,details) VALUES({$_SESSION['admin_id']},'".mysqli_real_escape_string($conn,$_SESSION['admin_name'])."','CREATE_ELECTION','Created: $title')");
    $msg="Election created successfully!";$msg_type="success";
}

if(isset($_GET['status'])){
    $eid=intval($_GET['eid']);$new_status=$_GET['status'];
    if(in_array($new_status,['open','paused','closed'])){
        mysqli_query($conn,"UPDATE elections SET status='$new_status' WHERE id=$eid");
        mysqli_query($conn,"INSERT INTO admin_logs (admin_id,admin_name,action,details) VALUES({$_SESSION['admin_id']},'".mysqli_real_escape_string($conn,$_SESSION['admin_name'])."','ELECTION_STATUS','Changed election #$eid to $new_status')");
        $msg="Election status changed to ".strtoupper($new_status)."!";$msg_type="success";
    }
}

if(isset($_GET['delete'])){
    mysqli_query($conn,"DELETE FROM elections WHERE id=".intval($_GET['delete']));
    $msg="Election deleted.";$msg_type="success";
}

$elections=mysqli_query($conn,"SELECT * FROM elections ORDER BY id DESC");
$cur=basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Elections — VoteMatrix Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php"><div class="brand-icon">⚙️</div><div class="brand-text"><div class="brand-name">VoteMatrix</div><div class="brand-sub">AI &amp; DS · JJ Magdum</div></div></a>
    <ul class="navbar-nav">
        <li><a href="../results.php" class="nav-link" target="_blank">🌐 Public</a></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>
<div class="admin-layout">
<div class="sidebar">
    <ul class="sidebar-nav">
        <li><a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a></li>
        <li><a href="elections.php" class="active"><span class="nav-icon">🗳️</span> Elections</a></li>
        <li><a href="candidates.php"><span class="nav-icon">👤</span> Candidates</a></li>
        <li><a href="voters.php"><span class="nav-icon">📋</span> Voters</a></li>
        <li><a href="results.php"><span class="nav-icon">📈</span> Results</a></li>
        <li><a href="audit_log.php"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="logs.php"><span class="nav-icon">📝</span> Admin Logs</a></li>
        <li><a href="settings.php"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
</div>
<div class="sidebar-content">
    <div class="page-header"><div class="page-title">🗳️ Elections</div><div class="page-subtitle">Create and manage elections · Control voting status</div></div>

    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><span><?=$msg_type==='success'?'✅':'⚠️'?></span> <?=htmlspecialchars($msg)?></div><?php endif; ?>

    <!-- Create Election -->
    <div class="card card-gold">
        <div class="card-header">➕ Create New Election</div>
        <form method="POST">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="margin:0;grid-column:1/-1;"><label class="form-label">Election Title *</label><input type="text" name="title" class="form-control" placeholder="e.g. Student Council Election 2025" required></div>
                <div class="form-group" style="margin:0;grid-column:1/-1;"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2" placeholder="Brief description of this election"></textarea></div>
                <div class="form-group" style="margin:0;"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" value="<?=date('Y-m-d')?>"></div>
                <div class="form-group" style="margin:0;"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control" value="<?=date('Y-m-d',strtotime('+30 days'))?>"></div>
                <div class="form-group" style="margin:0;"><label class="form-label">Initial Status</label><select name="status" class="form-control"><option value="open">🟢 Open (Voting Active)</option><option value="paused">🟡 Paused</option><option value="closed">🔴 Closed</option></select></div>
                <div style="display:flex;align-items:flex-end;"><button type="submit" name="create_election" class="btn btn-gold">🗳️ Create Election</button></div>
            </div>
        </form>
    </div>

    <!-- Elections List -->
    <div class="card">
        <div class="card-header">All Elections</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>Title</th><th>Period</th><th>Status</th><th>Controls</th><th>Actions</th></tr></thead>
                <tbody>
                <?php $n=1; while($e=mysqli_fetch_assoc($elections)): ?>
                <tr>
                    <td><?=$n++?></td>
                    <td><div style="font-weight:600;color:var(--navy);"><?=htmlspecialchars($e['title'])?></div><div style="font-size:0.78rem;color:var(--gray-400);"><?=htmlspecialchars(substr($e['description'],0,50))?>...</div></td>
                    <td style="font-size:0.82rem;color:var(--gray-500);"><?=$e['start_date']?date('d M Y',strtotime($e['start_date'])):'—'?> → <?=$e['end_date']?date('d M Y',strtotime($e['end_date'])):'—'?></td>
                    <td><span class="badge badge-<?=$e['status']==='open'?'success':($e['status']==='paused'?'warning':'danger')?>"><?=strtoupper($e['status'])?></span></td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <?php if($e['status']!=='open'): ?><a href="?status=open&eid=<?=$e['id']?>" class="btn btn-success btn-sm">▶ Start</a><?php endif; ?>
                            <?php if($e['status']==='open'): ?><a href="?status=paused&eid=<?=$e['id']?>" class="btn btn-warning btn-sm">⏸ Pause</a><?php endif; ?>
                            <?php if($e['status']!=='closed'): ?><a href="?status=closed&eid=<?=$e['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Close this election?')">⏹ Close</a><?php endif; ?>
                        </div>
                    </td>
                    <td><div style="display:flex;gap:6px;"><a href="candidates.php?election=<?=$e['id']?>" class="btn btn-outline btn-sm">Candidates</a><a href="?delete=<?=$e['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this election?')">Delete</a></div></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
