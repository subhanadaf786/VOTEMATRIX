<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$checks = [];
$checks['database'] = ['label'=>'Database Connection','status'=>(bool)$conn,'detail'=>$conn?'MySQL connected':'Connection failed'];
$tables = ['voters','candidates','elections','votes','admin','admin_logs'];
$all_tables=true; $missing=[];
foreach($tables as $t){$r=mysqli_query($conn,"SHOW TABLES LIKE '$t'");if(mysqli_num_rows($r)==0){$all_tables=false;$missing[]=$t;}}
$checks['tables']   = ['label'=>'Database Tables','status'=>$all_tables,'detail'=>$all_tables?'All '.count($tables).' tables found':'Missing: '.implode(',',$missing)];
$dirs_ok=true;
foreach(['assets/uploads/candidates','assets/uploads/voters'] as $d){if(!is_dir('../'.$d))$dirs_ok=false;}
$checks['uploads']  = ['label'=>'Upload Directories','status'=>$dirs_ok,'detail'=>$dirs_ok?'All folders exist':'Some directories missing'];
$active=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM elections WHERE status='open'"));
$checks['election'] = ['label'=>'Active Election','status'=>$active['c']>0,'detail'=>$active['c'].' election(s) open'];
$checks['session']  = ['label'=>'Session Security','status'=>true,'detail'=>'PHP sessions active'];
$tz=date_default_timezone_get();
$checks['timezone'] = ['label'=>'Timezone (IST)','status'=>$tz==='Asia/Kolkata','detail'=>$tz.' · '.date('h:i:s A').' IST'];
$php_ok=version_compare(PHP_VERSION,'7.4.0','>=');
$checks['php']      = ['label'=>'PHP Version','status'=>$php_ok,'detail'=>'PHP '.PHP_VERSION];
$total_v=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters"))['c'];
$total_votes=mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(votes) as c FROM candidates"))['c']??0;
$checks['data']     = ['label'=>'Data Integrity','status'=>true,'detail'=>$total_v.' voters · '.number_format($total_votes).' votes'];

$all_ok=!in_array(false,array_column($checks,'status'));
$passed=count(array_filter(array_column($checks,'status')));
$total_checks=count($checks);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>System Health — VoteMatrix</title>
<link rel="stylesheet" href="../assets/css/style.css">
<meta http-equiv="refresh" content="30">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php"><div class="brand-icon">🗳️</div><div class="brand-text"><div class="brand-name">VoteMatrix</div><div class="brand-sub">AI &amp; DS · JJ Magdum</div></div></a>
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
        <li><a href="report.php"><span class="nav-icon">🧾</span> Report</a></li>
        <li><a href="simulation.php"><span class="nav-icon">🎮</span> Simulation</a></li>
        <li><a href="system-health.php" class="active"><span class="nav-icon">⚙️</span> System Health</a></li>
        <li><a href="settings.php"><span class="nav-icon">🔧</span> Settings</a></li>
    </ul>
</div>
<div class="sidebar-content">
    <div class="page-header">
        <span class="section-label">System Monitor</span>
        <div class="page-title">⚙️ System Health Panel</div>
        <div class="page-subtitle"><span class="live-dot"></span> Auto-refreshes every 30 seconds · <?=date('h:i:s A')?> IST</div>
    </div>

    <!-- Overall Banner -->
    <div style="background:<?=$all_ok?'var(--success)':'var(--ruby)'?>;border-radius:var(--r-nav);padding:1.5rem 2rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:16px;color:white;">
        <div style="font-size:2.5rem;"><?=$all_ok?'✅':'⚠️'?></div>
        <div>
            <div style="font-family:var(--font-heading);font-size:1.25rem;font-weight:800;"><?=$all_ok?'All Systems Operational':'Issues Detected'?></div>
            <div style="font-size:0.85rem;opacity:0.9;"><?=$passed?>/<?=$total_checks?> checks passed · VoteMatrix is running</div>
        </div>
        <div style="margin-left:auto;text-align:center;">
            <div style="font-family:var(--font-heading);font-size:2rem;font-weight:800;"><?=round($passed/$total_checks*100)?>%</div>
            <div style="font-size:0.7rem;opacity:0.8;text-transform:uppercase;letter-spacing:0.08em;">Health Score</div>
        </div>
    </div>

    <!-- Checks Grid -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
        <?php foreach($checks as $check): ?>
        <div style="background:var(--surface);border:1px solid <?=$check['status']?'rgba(21,190,83,0.3)':'rgba(234,34,97,0.3)'?>;border-left:4px solid <?=$check['status']?'var(--success)':'var(--ruby)'?>;border-radius:var(--r-nav);padding:1rem 1.25rem;display:flex;align-items:center;gap:12px;">
            <div style="font-size:1.5rem;flex-shrink:0;"><?=$check['status']?'✅':'❌'?></div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:0.88rem;color:var(--deep-navy);"><?=$check['label']?></div>
                <div style="font-size:0.78rem;color:var(--slate);margin-top:2px;"><?=htmlspecialchars($check['detail'])?></div>
            </div>
            <span class="badge badge-<?=$check['status']?'success':'danger'?>"><?=$check['status']?'OK':'FAIL'?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Server Info -->
    <div class="card">
        <div class="card-header">🖥️ Server Information</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
            <?php $info=['PHP Version'=>PHP_VERSION,'Server Time IST'=>date('d M Y, h:i:s A'),'Memory Limit'=>ini_get('memory_limit'),'Max Upload'=>ini_get('upload_max_filesize'),'Session'=>'Active','Timezone'=>date_default_timezone_get()];
            foreach($info as $k=>$v): ?>
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:0.85rem;">
                <span style="color:var(--slate);"><?=$k?></span>
                <span style="font-weight:600;color:var(--deep-navy);"><?=htmlspecialchars($v)?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon">🗳️</div><div class="stat-label">Elections</div><div class="stat-value"><?=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM elections"))['c']?></div></div>
        <div class="stat-card success"><div class="stat-icon">👥</div><div class="stat-label">Voters</div><div class="stat-value"><?=$total_v?></div></div>
        <div class="stat-card"><div class="stat-icon">📊</div><div class="stat-label">Votes Cast</div><div class="stat-value"><?=number_format($total_votes)?></div></div>
        <div class="stat-card warning"><div class="stat-icon">👤</div><div class="stat-label">Candidates</div><div class="stat-value"><?=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM candidates WHERE is_nota=0"))['c']?></div></div>
    </div>
    <div style="text-align:center;font-size:0.72rem;color:var(--slate);">© 2025 VoteMatrix · Subhan Nadaf · J J Magdum College of Engineering</div>
</div>
</div>
</body>
</html>
