<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

// Stats
$total_voters = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters"))['c'];
$voted_count  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters WHERE has_voted=1"))['c'];
$total_votes  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(votes) as c FROM candidates"))['c'] ?? 0;
$turnout      = $total_voters > 0 ? round($voted_count/$total_voters*100) : 0;

// ALL elections with their data
$all_elections_res = mysqli_query($conn, "SELECT * FROM elections ORDER BY status='open' DESC, id DESC");
$all_elections = [];
while ($e = mysqli_fetch_assoc($all_elections_res)) {
    $e['candidates'] = [];
    $e['total_votes'] = 0;
    $cres = mysqli_query($conn, "SELECT * FROM candidates WHERE election_id={$e['id']} ORDER BY votes DESC");
    while ($c = mysqli_fetch_assoc($cres)) {
        $e['candidates'][] = $c;
        $e['total_votes'] += $c['votes'];
    }
    $e['voter_count'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT voter_id) as c FROM votes WHERE election_id={$e['id']}"))['c'];
    $all_elections[] = $e;
}

// Recent activity
$recent_votes = mysqli_query($conn,
    "SELECT v.voted_at, vr.full_name, c.name as cname, e.title as etitle
     FROM votes v
     JOIN voters vr ON v.voter_id=vr.id
     JOIN candidates c ON v.candidate_id=c.id
     JOIN elections e ON v.election_id=e.id
     ORDER BY v.voted_at DESC LIMIT 6");

$colors = ['#533afd','#1c1e54','#15be53','#ea2261','#f96bee','#9b6829'];
$cur = basename($_SERVER['PHP_SELF']);

function getInitials($n){$p=explode(' ',$n);return strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):''));}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Dashboard — VoteMatrix Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php">
        <div class="brand-icon">⚙️</div>
        <div class="brand-text">
            <div class="brand-name">VoteMatrix</div>
            <div class="brand-sub">AI &amp; DS · JJ Magdum</div>
        </div>
    </a>
    <ul class="navbar-nav">
        <li><a href="../results.php" class="nav-link" target="_blank">🌐 Public Site</a></li>
        <li style="font-size:0.82rem; color:var(--purple-light); padding:0 8px;">👤 <?= htmlspecialchars($_SESSION['admin_name']) ?></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<div class="admin-layout">
<div class="sidebar">
    <div class="sidebar-section-label">Main</div>
    <ul class="sidebar-nav">
        <li><a href="dashboard.php" class="<?=$cur==='dashboard.php'?'active':''?>"><span class="nav-icon">📊</span> Dashboard</a></li>
        <li><a href="elections.php" class="<?=$cur==='elections.php'?'active':''?>"><span class="nav-icon">🗳️</span> Elections</a></li>
        <li><a href="candidates.php" class="<?=$cur==='candidates.php'?'active':''?>"><span class="nav-icon">👤</span> Candidates</a></li>
        <li><a href="voters.php" class="<?=$cur==='voters.php'?'active':''?>"><span class="nav-icon">📋</span> Voters</a></li>
        <li><a href="results.php" class="<?=$cur==='results.php'?'active':''?>"><span class="nav-icon">📈</span> Results</a></li>
        <li><a href="audit_log.php" class="<?=$cur==='audit_log.php'?'active':''?>"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="simulation.php"><span class="nav-icon">🎮</span> Simulation</a></li>
        <li><a href="logs.php"><span class="nav-icon">📝</span> Admin Logs</a></li>
        <li><a href="settings.php" class="<?=$cur==='settings.php'?'active':''?>"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
    <div class="sidebar-section-label">Quick Links</div>
    <ul class="sidebar-nav">
        <li><a href="../predict.php" target="_blank"><span class="nav-icon">🔮</span> Predictions</a></li>
        <li><a href="../verify.php" target="_blank"><span class="nav-icon">🔍</span> Verify Vote</a></li>
        <li><a href="export_csv.php?election=<?= $all_elections[0]['id'] ?? 0 ?>"><span class="nav-icon">⬇️</span> Export CSV</a></li>
    </ul>
    <div class="sidebar-stats">
        <div class="s-label">Live Stats</div>
        <div class="s-row"><span>Total Votes</span><span class="s-val"><?= $total_votes ?></span></div>
        <div class="s-row"><span>Turnout</span><span class="s-val"><?= $turnout ?>%</span></div>
        <div class="s-row"><span>Pending</span><span class="s-val"><?= $total_voters - $voted_count ?></span></div>
    </div>
</div>

<div class="sidebar-content">
    <div class="page-header">
        <span class="section-label">Control Center</span>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Welcome back, <strong><?= htmlspecialchars($_SESSION['admin_name']) ?></strong> · <?= date('d M Y, h:i A') ?> IST</div>
    </div>

    <!-- Global Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">🗳️</div>
            <div class="stat-label">Total Votes</div>
            <div class="stat-value"><?= number_format($total_votes) ?></div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon">✅</div>
            <div class="stat-label">Voted</div>
            <div class="stat-value"><?= number_format($voted_count) ?></div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">⏳</div>
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?= number_format($total_voters - $voted_count) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📈</div>
            <div class="stat-label">Turnout</div>
            <div class="stat-value"><?= $turnout ?>%</div>
        </div>
    </div>

    <!-- ========================
         EACH ELECTION CARD
         ======================== -->
    <div style="margin-bottom:1.5rem;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem;">
            <h3 style="font-family:var(--font-heading); font-size:1.1rem; color:var(--deep-navy);">🗳️ Elections — Live Status</h3>
            <a href="elections.php" class="btn btn-ghost btn-sm">Manage Elections →</a>
        </div>

        <?php if (empty($all_elections)): ?>
        <div class="card" style="text-align:center; padding:2rem; color:var(--slate);">
            No elections found. <a href="elections.php" style="color:var(--purple);">Create one →</a>
        </div>
        <?php endif; ?>

        <?php foreach ($all_elections as $ei => $elec):
            $leader   = $elec['candidates'][0] ?? null;
            $runner   = $elec['candidates'][1] ?? null;
            $ev_total = $elec['total_votes'];
            $lpct     = $leader && $ev_total > 0 ? round($leader['votes']/$ev_total*100) : 0;
            $rpct     = $runner && $ev_total > 0 ? round($runner['votes']/$ev_total*100) : 0;
            $margin   = $leader && $runner ? $leader['votes'] - $runner['votes'] : 0;
        ?>
        <div class="card status-<?= $elec['status'] ?>" style="margin-bottom:1rem;">
            <!-- Election Header -->
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:1.25rem;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:10px; height:10px; border-radius:50%; background:<?= $elec['status']==='open'?'var(--success)':($elec['status']==='paused'?'var(--warning)':'var(--ruby)') ?>; flex-shrink:0; animation:<?= $elec['status']==='open'?'pulseDot 2s infinite':'none' ?>;"></div>
                    <div>
                        <div style="font-family:var(--font-heading); font-size:1rem; font-weight:700; color:var(--deep-navy);"><?= htmlspecialchars($elec['title']) ?></div>
                        <div style="font-size:0.75rem; color:var(--slate);"><?= htmlspecialchars($elec['description']) ?></div>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <span class="badge badge-<?= $elec['status']==='open'?'success':($elec['status']==='paused'?'warning':'neutral') ?>">
                        <?= strtoupper($elec['status']) ?>
                    </span>
                    <a href="results.php?election=<?= $elec['id'] ?>" class="btn btn-ghost btn-sm">Full Results</a>
                    <a href="elections.php" class="btn btn-info btn-sm">Manage</a>
                </div>
            </div>

            <?php if ($ev_total == 0): ?>
            <div style="text-align:center; padding:1.5rem; background:var(--page-bg); border-radius:var(--r-card); color:var(--slate); font-size:0.875rem;">
                ⏳ No votes cast yet in this election
            </div>

            <?php else: ?>
            <!-- Stats Row -->
            <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:0.75rem; margin-bottom:1.25rem;">
                <div style="background:var(--page-bg); border-radius:var(--r-card); padding:0.875rem; text-align:center;">
                    <div style="font-size:1.4rem; font-weight:800; color:var(--deep-navy); font-family:var(--font-heading);"><?= $ev_total ?></div>
                    <div style="font-size:0.7rem; color:var(--slate); text-transform:uppercase; letter-spacing:0.08em; margin-top:2px;">Total Votes</div>
                </div>
                <div style="background:var(--page-bg); border-radius:var(--r-card); padding:0.875rem; text-align:center;">
                    <div style="font-size:1.4rem; font-weight:800; color:var(--success); font-family:var(--font-heading);"><?= $elec['voter_count'] ?></div>
                    <div style="font-size:0.7rem; color:var(--slate); text-transform:uppercase; letter-spacing:0.08em; margin-top:2px;">Voters Participated</div>
                </div>
                <div style="background:var(--page-bg); border-radius:var(--r-card); padding:0.875rem; text-align:center;">
                    <div style="font-size:1.4rem; font-weight:800; color:var(--purple); font-family:var(--font-heading);"><?= count($elec['candidates']) ?></div>
                    <div style="font-size:0.7rem; color:var(--slate); text-transform:uppercase; letter-spacing:0.08em; margin-top:2px;">Candidates</div>
                </div>
            </div>

            <!-- Who's Leading -->
            <?php if ($leader): ?>
            <div style="background:var(--brand-dark); border-radius:var(--r-nav); padding:1rem 1.25rem; display:flex; align-items:center; gap:14px; margin-bottom:1rem; border:1px solid rgba(83,58,253,0.2);">
                <div style="font-size:1.75rem;">🏆</div>
                <div style="flex:1;">
                    <div style="font-size:0.62rem; color:var(--purple-light); text-transform:uppercase; letter-spacing:0.12em; font-weight:700; margin-bottom:2px;">Leading in <?= htmlspecialchars($elec['title']) ?></div>
                    <div style="font-family:var(--font-heading); font-size:1.1rem; font-weight:800; color:white;"><?= htmlspecialchars($leader['name']) ?></div>
                    <div style="font-size:0.78rem; color:var(--purple-light);"><?= htmlspecialchars($leader['party']) ?></div>
                </div>
                <div style="text-align:center;">
                    <div style="font-family:var(--font-heading); font-size:1.75rem; font-weight:800; color:var(--purple-light);"><?= $lpct ?>%</div>
                    <div style="font-size:0.65rem; color:var(--slate);"><?= $leader['votes'] ?> votes</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- All Candidates Bars -->
            <?php foreach ($elec['candidates'] as $ci => $c):
                $cpct = $ev_total > 0 ? round($c['votes']/$ev_total*100) : 0;
            ?>
            <div style="margin-bottom:10px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px;">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <?php if (!empty($c['photo']) && $c['photo'] !== 'default.png' && file_exists("../assets/uploads/candidates/".$c['photo'])): ?>
                        <img src="../assets/uploads/candidates/<?= htmlspecialchars($c['photo']) ?>" style="width:28px;height:28px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                        <?php else: ?>
                        <div style="width:28px;height:28px;border-radius:50%;background:<?= $colors[$ci%count($colors)] ?>;display:flex;align-items:center;justify-content:center;font-weight:700;color:white;font-size:0.65rem;flex-shrink:0;"><?= getInitials($c['name']) ?></div>
                        <?php endif; ?>
                        <div style="font-size:0.85rem; font-weight:<?= $ci===0?'700':'500' ?>; color:var(--deep-navy);">
                            <?= htmlspecialchars($c['name']) ?>
                            <?php if ($ci===0): ?><span class="badge badge-primary" style="font-size:0.58rem; margin-left:4px;">Leader</span><?php endif; ?>
                        </div>
                    </div>
                    <div style="font-size:0.82rem; font-weight:600; color:var(--deep-navy);"><?= $c['votes'] ?> <span style="font-weight:400; color:var(--slate); font-size:0.75rem;">(<?= $cpct ?>%)</span></div>
                </div>
                <div style="height:8px; background:var(--border); border-radius:20px; overflow:hidden;">
                    <div style="height:8px; width:<?= $cpct ?>%; background:<?= $colors[$ci%count($colors)] ?>; border-radius:20px; transition:width 1s ease;"></div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if ($runner && $margin > 0): ?>
            <div style="margin-top:10px; padding:8px 12px; background:var(--info-pale); border-radius:var(--r-btn); font-size:0.8rem; color:var(--purple-deep);">
                📊 <?= htmlspecialchars($leader['name']) ?> leads by <strong><?= $margin ?> votes</strong> over <?= htmlspecialchars($runner['name']) ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Bottom Row -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">

        <!-- Voter Status -->
        <div class="card">
            <div class="card-header">👥 Voter Status</div>
            <div class="voter-status-grid">
                <div class="voter-status-card voted">
                    <div class="voter-status-num"><?= $voted_count ?></div>
                    <div class="voter-status-label">✅ Voted</div>
                </div>
                <div class="voter-status-card not-voted">
                    <div class="voter-status-num"><?= $total_voters - $voted_count ?></div>
                    <div class="voter-status-label">⏳ Pending</div>
                </div>
            </div>
            <a href="voters.php" class="btn btn-ghost btn-sm btn-block">Manage Voters →</a>
        </div>

        <!-- Recent Activity -->
        <div class="card">
            <div class="card-header">⚡ Recent Votes <a href="logs.php" style="font-size:0.78rem; font-weight:400; color:var(--purple); text-decoration:none;">View all →</a></div>
            <div class="activity-feed">
                <?php $cnt = 0; while ($rv = mysqli_fetch_assoc($recent_votes)): $cnt++; ?>
                <div class="activity-item">
                    <div class="activity-dot"></div>
                    <div class="activity-text">
                        <strong><?= htmlspecialchars($rv['full_name']) ?></strong> voted in <em><?= htmlspecialchars($rv['etitle']) ?></em>
                    </div>
                    <div class="activity-time"><?= date('H:i', strtotime($rv['voted_at'])) ?></div>
                </div>
                <?php endwhile; ?>
                <?php if ($cnt === 0): ?>
                <div style="text-align:center; padding:1rem; color:var(--slate); font-size:0.875rem;">No votes cast yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">⚡ Quick Actions</div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="voters.php" class="btn btn-primary btn-sm">➕ Add Voter</a>
            <a href="candidates.php" class="btn btn-primary btn-sm">➕ Add Candidate</a>
            <a href="elections.php" class="btn btn-ghost btn-sm">🗳️ Manage Elections</a>
            <a href="results.php" class="btn btn-ghost btn-sm">📈 Full Results</a>
            <a href="../predict.php" class="btn btn-ghost btn-sm" target="_blank">🔮 Predictions</a>
            <a href="export_csv.php?election=<?= $all_elections[0]['id'] ?? 0 ?>" class="btn btn-info btn-sm">⬇️ Export CSV</a>
            <a href="../results.php" class="btn btn-info btn-sm" target="_blank">🌐 Public Results</a>
        </div>
    </div>

    <div style="text-align:center; font-size:0.72rem; color:var(--slate); padding:1rem 0;">
        © 2025 VoteMatrix · Developed by Subhan Nadaf · J J Magdum College of Engineering · AI & DS Department
    </div>
</div>
</div>

</body>
</html>
