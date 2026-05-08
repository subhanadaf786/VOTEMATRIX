<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Get suspicious activities
$suspicious_res = mysqli_query($conn,
    "SELECT sa.*, vr.voter_id as vid, vr.full_name
     FROM suspicious_activity sa
     LEFT JOIN voters vr ON sa.voter_id = vr.id
     ORDER BY sa.created_at DESC LIMIT 50");

// Stats
$total_sus    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM suspicious_activity"))['c'];
$high_sus     = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM suspicious_activity WHERE severity='high'"))['c'];
$dup_attempts = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(duplicate_attempts) as c FROM voters"))['c'] ?? 0;
$flagged_ips  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(DISTINCT ip_address) as c FROM suspicious_activity"))['c'];

// Voters with most duplicate attempts
$dup_voters = mysqli_query($conn,"SELECT voter_id, full_name, duplicate_attempts, ip_address FROM voters WHERE duplicate_attempts > 0 ORDER BY duplicate_attempts DESC LIMIT 10");

// IP analysis
$ip_analysis = mysqli_query($conn,"SELECT ip_address, COUNT(*) as attempts, MAX(created_at) as last_seen FROM suspicious_activity GROUP BY ip_address ORDER BY attempts DESC LIMIT 10");

$cur = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Security Panel — VoteMatrix</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php">
        <div class="brand-logo">🗳️</div>
        <div><div class="brand-name">VoteMatrix</div><div class="brand-tag">Admin Control Panel</div></div>
    </a>
    <ul class="navbar-nav">
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<div class="admin-layout">
<div class="sidebar">
    <div class="sidebar-label">Main</div>
    <ul class="sidebar-nav">
        <li><a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a></li>
        <li><a href="elections.php"><span class="nav-icon">🗳️</span> Elections</a></li>
        <li><a href="candidates.php"><span class="nav-icon">👤</span> Candidates</a></li>
        <li><a href="voters.php"><span class="nav-icon">📋</span> Voters</a></li>
        <li><a href="results.php"><span class="nav-icon">📈</span> Results</a></li>
    </ul>
    <div class="sidebar-label">Security</div>
    <ul class="sidebar-nav">
        <li><a href="security.php" class="active"><span class="nav-icon">🛡️</span> Security</a></li>
        <li><a href="audit_log.php"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="logs.php"><span class="nav-icon">📝</span> Admin Logs</a></li>
    </ul>
    <div class="sidebar-label">Tools</div>
    <ul class="sidebar-nav">
        <li><a href="notifications.php"><span class="nav-icon">🔔</span> Notifications</a></li>
        <li><a href="system-health.php"><span class="nav-icon">⚙️</span> System Health</a></li>
        <li><a href="generate-test-data.php"><span class="nav-icon">🧪</span> Test Data</a></li>
        <li><a href="report.php"><span class="nav-icon">🧾</span> Report</a></li>
        <li><a href="settings.php"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
</div>

<div class="sidebar-content">
    <div class="page-header">
        <div class="page-badge">🛡️ Security Center</div>
        <div class="page-title">Fraud Detection & Security</div>
        <div class="page-subtitle">Real-time monitoring of suspicious activity · All times IST</div>
    </div>

    <!-- Overall Status -->
    <?php if ($total_sus == 0): ?>
    <div class="fraud-safe" style="margin-bottom:1.5rem;font-size:1rem;padding:16px 20px;">
        <span style="font-size:1.5rem;">🛡️</span>
        <div>
            <strong>No Fraud Detected ✅</strong>
            <div style="font-size:0.85rem;font-weight:400;margin-top:2px;">System is running clean. All votes appear legitimate.</div>
        </div>
    </div>
    <?php else: ?>
    <div class="fraud-warn" style="margin-bottom:1.5rem;font-size:1rem;padding:16px 20px;">
        <span style="font-size:1.5rem;">⚠️</span>
        <div>
            <strong>Suspicious Activity Detected!</strong>
            <div style="font-size:0.85rem;font-weight:400;margin-top:2px;"><?= $high_sus ?> high severity + <?= $total_sus - $high_sus ?> other alerts found. Review below.</div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
        <div class="stat-card"><span class="stat-icon">⚠️</span><div class="stat-label">Total Alerts</div><div class="stat-value"><?= $total_sus ?></div></div>
        <div class="stat-card ruby"><span class="stat-icon">🚨</span><div class="stat-label">High Severity</div><div class="stat-value"><?= $high_sus ?></div></div>
        <div class="stat-card"><span class="stat-icon">🔁</span><div class="stat-label">Dup. Attempts Blocked</div><div class="stat-value"><?= $dup_attempts ?></div></div>
        <div class="stat-card"><span class="stat-icon">🌐</span><div class="stat-label">Flagged IPs</div><div class="stat-value"><?= $flagged_ips ?></div></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

        <!-- Suspicious Activity Log -->
        <div class="card">
            <div class="card-header">⚠️ Suspicious Activity Log</div>
            <?php if (mysqli_num_rows($suspicious_res) === 0): ?>
            <div style="text-align:center;padding:2rem;color:var(--slate);">✅ No suspicious activity recorded.</div>
            <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:8px;max-height:400px;overflow-y:auto;">
                <?php while ($s = mysqli_fetch_assoc($suspicious_res)): ?>
                <div style="padding:10px 12px;border-radius:var(--r-feat);border:1px solid var(--border);background:<?= $s['severity']==='high'?'var(--danger-pale)':($s['severity']==='medium'?'#fffdf0':'var(--off-white)') ?>;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
                        <span style="font-size:0.78rem;font-weight:700;color:<?= $s['severity']==='high'?'var(--ruby)':($s['severity']==='medium'?'#9b6829':'var(--slate)') ?>;">
                            <?= $s['severity']==='high'?'🚨':($s['severity']==='medium'?'⚠️':'ℹ️') ?>
                            <?= strtoupper(str_replace('_',' ',$s['action'])) ?>
                        </span>
                        <span style="font-size:0.72rem;color:var(--slate);"><?= date('d M, h:i A', strtotime($s['created_at'])) ?> IST</span>
                    </div>
                    <div style="font-size:0.82rem;color:var(--slate);"><?= htmlspecialchars($s['details']) ?></div>
                    <?php if ($s['full_name']): ?>
                    <div style="font-size:0.75rem;color:var(--slate);margin-top:3px;">Voter: <strong><?= htmlspecialchars($s['full_name']) ?></strong> (<?= htmlspecialchars($s['vid']) ?>)</div>
                    <?php endif; ?>
                    <div style="font-size:0.72rem;color:var(--slate);margin-top:2px;">IP: <?= htmlspecialchars($s['ip_address']) ?></div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Right Column -->
        <div>
            <!-- Duplicate Attempt Voters -->
            <div class="card" style="margin-bottom:1.5rem;">
                <div class="card-header">🔁 Blocked Duplicate Attempts</div>
                <?php if (mysqli_num_rows($dup_voters) === 0): ?>
                <div style="text-align:center;padding:1rem;color:var(--slate);font-size:0.875rem;">✅ No duplicate attempts.</div>
                <?php else: ?>
                <div class="table-wrap">
                <table>
                    <thead><tr><th>Voter</th><th>ID</th><th>Attempts</th><th>IP</th></tr></thead>
                    <tbody>
                    <?php while ($dv = mysqli_fetch_assoc($dup_voters)): ?>
                    <tr>
                        <td style="font-weight:500;color:var(--navy);"><?= htmlspecialchars($dv['full_name']) ?></td>
                        <td><code style="font-size:0.78rem;"><?= htmlspecialchars($dv['voter_id']) ?></code></td>
                        <td><span class="badge badge-danger"><?= $dv['duplicate_attempts'] ?> blocked</span></td>
                        <td style="font-size:0.75rem;color:var(--slate);"><?= htmlspecialchars($dv['ip_address'] ?? '—') ?></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- IP Analysis -->
            <div class="card">
                <div class="card-header">🌐 IP Address Analysis</div>
                <?php if (mysqli_num_rows($ip_analysis) === 0): ?>
                <div style="text-align:center;padding:1rem;color:var(--slate);font-size:0.875rem;">✅ No flagged IPs.</div>
                <?php else: ?>
                <?php while ($ia = mysqli_fetch_assoc($ip_analysis)): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:0.85rem;">
                    <div>
                        <code style="color:var(--navy);font-size:0.82rem;"><?= htmlspecialchars($ia['ip_address']) ?></code>
                        <div style="font-size:0.72rem;color:var(--slate);">Last: <?= date('d M, h:i A',strtotime($ia['last_seen'])) ?> IST</div>
                    </div>
                    <span class="badge badge-<?= $ia['attempts']>3?'danger':'warning' ?>"><?= $ia['attempts'] ?> alerts</span>
                </div>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Clear Logs -->
    <div class="card" style="border-top:3px solid var(--ruby);">
        <div class="card-header" style="color:var(--ruby);">⚠️ Danger Zone</div>
        <div style="display:flex;gap:10px;align-items:center;">
            <a href="?clear_logs=1" class="btn btn-danger btn-sm" onclick="return confirm('Clear all security logs?')">Clear Security Logs</a>
            <a href="?reset_attempts=1" class="btn btn-warning btn-sm" onclick="return confirm('Reset all duplicate attempt counters?')">Reset All Counters</a>
            <span style="font-size:0.8rem;color:var(--slate);">⚠️ These actions cannot be undone.</span>
        </div>
    </div>
</div>
</div>

<div class="copyright-bar">
    <span>VoteMatrix © 2025 <strong>Subhan Nadaf</strong> · J J Magdum College of Engineering · AI & DS</span>
</div>

<?php
// Handle clear actions
if (isset($_GET['clear_logs'])) {
    mysqli_query($conn,"DELETE FROM suspicious_activity");
    mysqli_query($conn,"INSERT INTO admin_logs (admin_id,admin_name,action,details,ip_address) VALUES ({$_SESSION['admin_id']},'".mysqli_real_escape_string($conn,$_SESSION['admin_name'])."','CLEAR_SECURITY_LOGS','Cleared all security logs','$ip')");
    header("Location: security.php"); exit();
}
if (isset($_GET['reset_attempts'])) {
    mysqli_query($conn,"UPDATE voters SET duplicate_attempts=0");
    header("Location: security.php"); exit();
}
?>
</body>
</html>
