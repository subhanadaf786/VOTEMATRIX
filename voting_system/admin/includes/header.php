<?php
// Shared admin header - include at top of every admin page
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

$current_page = basename($_SERVER['PHP_SELF']);

function nav_active($page) {
    global $current_page;
    return $current_page === $page ? 'active' : '';
}

// Fetch quick stats for sidebar
$total_voters_h = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM voters"))['c'];
$voted_count_h  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM voters WHERE has_voted=1"))['c'];
$open_elections = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM elections WHERE status='open'"))['c'];
?>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php">
        <div class="icon">⚙️</div> VoteMatrix Admin
    </a>
    <ul class="navbar-nav">
        <li>
            <?php if ($open_elections > 0): ?>
                <span class="badge badge-success" style="margin-right:8px;">● <?= $open_elections ?> Election<?= $open_elections>1?'s':'' ?> Open</span>
            <?php else: ?>
                <span class="badge badge-danger" style="margin-right:8px;">● No Open Elections</span>
            <?php endif; ?>
        </li>
        <li><a href="../results.php" class="nav-link" target="_blank">🌐 Public Site</a></li>
        <li style="font-size:0.9rem; color:var(--gray-500); padding:0 8px;">👤 <?= htmlspecialchars($_SESSION['admin_name']) ?></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<div class="admin-layout">
    <div class="sidebar">
        <div style="padding:0 0 1rem; margin-bottom:1rem; border-bottom:1px solid var(--gray-100);">
            <div style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.08em; color:var(--gray-400); font-weight:600; margin-bottom:10px;">Navigation</div>
        </div>
        <ul class="sidebar-nav">
            <li><a href="dashboard.php" class="<?= nav_active('dashboard.php') ?>">📊 &nbsp;Dashboard</a></li>
            <li><a href="elections.php" class="<?= nav_active('elections.php') ?>">🗳️ &nbsp;Elections</a></li>
            <li><a href="candidates.php" class="<?= nav_active('candidates.php') ?>">👤 &nbsp;Candidates</a></li>
            <li><a href="voters.php" class="<?= nav_active('voters.php') ?>">📋 &nbsp;Voters</a></li>
            <li><a href="results.php" class="<?= nav_active('results.php') ?>">📈 &nbsp;Results</a></li>
            <li><a href="audit_log.php" class="<?= nav_active('audit_log.php') ?>">🔍 &nbsp;Audit Log</a></li>
            <li><a href="settings.php" class="<?= nav_active('settings.php') ?>">⚙️ &nbsp;Settings</a></li>
        </ul>

        <div style="margin-top:auto; padding-top:2rem; border-top:1px solid var(--gray-100); margin-top:2rem;">
            <div style="font-size:0.78rem; color:var(--gray-400); line-height:1.6;">
                <div>Voters: <strong><?= $voted_count_h ?>/<?= $total_voters_h ?></strong></div>
                <div>Turnout: <strong><?= $total_voters_h > 0 ? round($voted_count_h/$total_voters_h*100) : 0 ?>%</strong></div>
            </div>
        </div>
    </div>
    <div class="sidebar-content">
