<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$filter_election = isset($_GET['election']) ? intval($_GET['election']) : 0;
$elections_res   = mysqli_query($conn, "SELECT * FROM elections ORDER BY id DESC");
$elections = [];
while ($e = mysqli_fetch_assoc($elections_res)) $elections[] = $e;
if (!$filter_election && !empty($elections)) $filter_election = $elections[0]['id'];

$total_votes = 0;
$candidates  = [];
$election    = null;

if ($filter_election) {
    $election = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM elections WHERE id=$filter_election"));

    // ONLY real votes (is_demo=0) — demo votes NEVER included here
    $res = mysqli_query($conn, "SELECT * FROM candidates WHERE election_id=$filter_election AND is_nota=0 ORDER BY votes DESC");
    while ($c = mysqli_fetch_assoc($res)) {
        $candidates[] = $c;
        $total_votes += $c['votes']; // votes column = real votes only
    }
}

// Real voter stats only (exclude DEMO% voter IDs)
$total_real_voters = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM voters WHERE voter_id NOT LIKE 'DEMO%'"))['c'];

$real_voted = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(DISTINCT voter_id) as c FROM votes
     WHERE election_id=$filter_election AND is_demo=0"))['c'];

$turnout = $total_real_voters > 0 ? round($real_voted / $total_real_voters * 100) : 0;

// Demo stats (just to show separately — not mixed)
$demo_votes_total = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT SUM(demo_votes) as t FROM candidates WHERE election_id=$filter_election"))['t'] ?? 0;

$colors     = ['#533afd','#1c1e54','#15be53','#ea2261','#f96bee','#9b6829'];
$bar_colors = ['#533afd','#1c1e54','#15be53','#ea2261','#f96bee','#9b6829'];

function getInitials($n) {
    $p = explode(' ', $n);
    return strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):''));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Results — VoteMatrix Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<style>
.demo-excluded-badge {
    display:inline-flex;align-items:center;gap:5px;
    padding:3px 10px;border-radius:20px;font-size:0.7rem;font-weight:700;
    background:rgba(21,190,83,0.1);color:var(--success);
    border:1px solid rgba(21,190,83,0.2);
}
.demo-info-bar {
    background:rgba(83,58,253,0.08);
    border:1px solid rgba(83,58,253,0.2);
    border-radius:var(--r-btn);
    padding:8px 14px;
    font-size:0.78rem;
    color:var(--purple);
    display:flex;align-items:center;gap:8px;
    margin-bottom:1.25rem;
}
</style>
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
        <li><a href="../results.php" class="nav-link" target="_blank">🌐 Public Results</a></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<div class="admin-layout">
<div class="sidebar">
    <ul class="sidebar-nav">
        <li><a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a></li>
        <li><a href="elections.php"><span class="nav-icon">🗳️</span> Elections</a></li>
        <li><a href="candidates.php"><span class="nav-icon">👤</span> Candidates</a></li>
        <li><a href="voters.php"><span class="nav-icon">📋</span> Voters</a></li>
        <li><a href="results.php" class="active"><span class="nav-icon">📈</span> Results</a></li>
        <li><a href="report.php"><span class="nav-icon">🧾</span> Report</a></li>
        <li><a href="simulation.php"><span class="nav-icon">🎮</span> Simulation</a></li>
        <li><a href="audit_log.php"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="system-health.php"><span class="nav-icon">⚙️</span> System Health</a></li>
        <li><a href="settings.php"><span class="nav-icon">🔧</span> Settings</a></li>
    </ul>
    <div class="sidebar-stats">
        <div class="s-label">Real Votes Only</div>
        <div class="s-row"><span>Real Votes</span><span class="s-val"><?= number_format($total_votes) ?></span></div>
        <div class="s-row"><span>Turnout</span><span class="s-val"><?= $turnout ?>%</span></div>
        <div class="s-row"><span>Demo Votes</span><span class="s-val" style="color:var(--purple-light);"><?= number_format($demo_votes_total) ?> (excluded)</span></div>
    </div>
</div>

<div class="sidebar-content">

    <!-- Header -->
    <div class="page-header" style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <div>
            <span class="section-label">Official Results</span>
            <div class="page-title">📈 Election Results</div>
            <div class="page-subtitle">
                <?= $election ? htmlspecialchars($election['title']) : 'Select an election' ?>
                &nbsp;·&nbsp;
                <span class="demo-excluded-badge">✅ Demo votes excluded</span>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <form method="GET">
                <select name="election" class="form-control" onchange="this.form.submit()" style="width:auto;">
                    <?php foreach ($elections as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $filter_election==$e['id']?'selected':'' ?>>
                        <?= htmlspecialchars($e['title']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="../predict.php" class="btn btn-ghost btn-sm" target="_blank">🔮 Predict</a>
            <a href="export_csv.php?election=<?= $filter_election ?>" class="btn btn-info btn-sm">⬇️ CSV</a>
            <a href="simulation.php?election=<?= $filter_election ?>" class="btn btn-ghost btn-sm">🎮 Simulation</a>
        </div>
    </div>

    <!-- Demo Excluded Notice -->
    <div class="demo-info-bar">
        <span>🎮</span>
        <span>
            This page shows <strong>real votes only</strong>.
            <?php if ($demo_votes_total > 0): ?>
                <strong><?= number_format($demo_votes_total) ?> demo votes</strong> are excluded and shown separately in
                <a href="simulation.php?election=<?= $filter_election ?>" style="color:var(--purple);font-weight:600;">Simulation Mode →</a>
            <?php else: ?>
                No demo votes exist for this election.
            <?php endif; ?>
        </span>
    </div>

    <!-- Real Stats Only -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
        <div class="stat-card success">
            <div class="stat-icon">🗳️</div>
            <div class="stat-label">Real Votes</div>
            <div class="stat-value"><?= number_format($total_votes) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-label">Candidates</div>
            <div class="stat-value"><?= count($candidates) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-label">Real Voted</div>
            <div class="stat-value"><?= number_format($real_voted) ?></div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">📈</div>
            <div class="stat-label">Real Turnout</div>
            <div class="stat-value"><?= $turnout ?>%</div>
        </div>
    </div>

    <!-- Winner Banner (real votes only) -->
    <?php if (!empty($candidates) && $total_votes > 0):
        $w    = $candidates[0];
        $wpct = round($w['votes'] / $total_votes * 100);
        $runner = $candidates[1] ?? null;
        $margin = $runner ? $w['votes'] - $runner['votes'] : $w['votes'];
    ?>
    <div class="winner-banner">
        <div class="winner-trophy">🏆</div>
        <div>
            <div class="winner-title">🟢 Real Mode — Leading Candidate</div>
            <div class="winner-name"><?= htmlspecialchars($w['name']) ?></div>
            <div class="winner-sub">
                <?= htmlspecialchars($w['party']) ?> ·
                <?= number_format($w['votes']) ?> real votes ·
                <?php if ($runner): ?>
                Lead of <?= $margin ?> over <?= htmlspecialchars($runner['name']) ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="winner-pct">
            <div class="winner-pct-num"><?= $wpct ?>%</div>
            <div class="winner-pct-label">real vote share</div>
        </div>
    </div>
    <?php elseif ($total_votes == 0): ?>
    <div class="alert alert-info">
        <span>ℹ️</span>
        No real votes cast yet.
        <?php if ($demo_votes_total > 0): ?>
            However <strong><?= $demo_votes_total ?> demo votes</strong> exist —
            <a href="simulation.php?election=<?= $filter_election ?>" style="color:var(--purple);font-weight:600;">view in Simulation Mode →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Results + Charts -->
    <div style="display:grid;grid-template-columns:1fr 320px;gap:1.5rem;align-items:start;">

        <!-- Real Results Bars -->
        <div class="card">
            <div class="card-header">
                📊 Vote Breakdown
                <span style="font-size:0.75rem;font-weight:400;color:var(--slate);">Real voters only · Demo excluded</span>
            </div>

            <?php if (empty($candidates)): ?>
            <div style="text-align:center;padding:2rem;color:var(--slate);">No candidates found.</div>

            <?php elseif ($total_votes == 0): ?>
            <div style="text-align:center;padding:2rem;color:var(--slate);">No real votes cast yet.</div>

            <?php else: ?>
            <?php foreach ($candidates as $i => $c):
                $pct = $total_votes > 0 ? round($c['votes'] / $total_votes * 100) : 0;
                $rank_icons = ['🥇','🥈','🥉','4️⃣','5️⃣','6️⃣'];
            ?>
            <div class="result-bar-wrap">
                <div class="result-bar-info">
                    <div class="result-bar-left">
                        <!-- Rank -->
                        <div style="font-size:1.2rem;flex-shrink:0;"><?= $rank_icons[$i] ?? ($i+1).'.' ?></div>

                        <?php if (!empty($c['photo']) && $c['photo'] !== 'default.png' && file_exists("../assets/uploads/candidates/".$c['photo'])): ?>
                        <img src="../assets/uploads/candidates/<?= htmlspecialchars($c['photo']) ?>"
                             class="result-candidate-avatar" style="object-fit:cover;">
                        <?php else: ?>
                        <div class="result-candidate-avatar" style="background:<?= $colors[$i%count($colors)] ?>;">
                            <?= getInitials($c['name']) ?>
                        </div>
                        <?php endif; ?>

                        <div>
                            <div class="result-bar-name">
                                <?= htmlspecialchars($c['name']) ?>
                                <?php if ($i === 0 && $total_votes > 0): ?>
                                <span class="badge badge-success" style="font-size:0.6rem;margin-left:6px;">🟢 Leading</span>
                                <?php endif; ?>
                            </div>
                            <div class="result-bar-party"><?= htmlspecialchars($c['party']) ?></div>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div class="result-bar-votes"><?= number_format($c['votes']) ?></div>
                        <div style="font-size:0.7rem;color:var(--slate);">real votes</div>
                    </div>
                </div>
                <div class="result-bar-track">
                    <div class="result-bar-fill" style="width:<?= $pct ?>%;background:<?= $bar_colors[$i%count($bar_colors)] ?>;"></div>
                </div>
                <div class="result-pct"><?= $pct ?>%</div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pie Chart -->
        <div class="card">
            <div class="card-header" style="font-size:0.88rem;">🥧 Real Vote Share</div>
            <?php if ($total_votes > 0): ?>
            <canvas id="pieChart" style="max-height:250px;"></canvas>
            <?php else: ?>
            <div style="text-align:center;padding:2rem;color:var(--slate);font-size:0.875rem;">No real votes yet</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bar Chart -->
    <?php if ($total_votes > 0): ?>
    <div class="card">
        <div class="card-header">📊 Votes Per Candidate <span style="font-size:0.75rem;font-weight:400;color:var(--slate);">Real votes only</span></div>
        <canvas id="barChart" style="max-height:280px;"></canvas>
    </div>
    <?php endif; ?>

    <!-- Summary Table -->
    <?php if (!empty($candidates)): ?>
    <div class="card">
        <div class="card-header">
            📋 Summary Table
            <span class="demo-excluded-badge">✅ Real votes only</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Candidate</th>
                        <th>Party</th>
                        <th>Real Votes</th>
                        <th>Percentage</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $rank_icons = ['🥇','🥈','🥉','4️⃣','5️⃣','6️⃣'];
                    foreach ($candidates as $i => $c):
                        $pct = $total_votes > 0 ? round($c['votes']/$total_votes*100,1) : 0;
                    ?>
                    <tr>
                        <td style="font-size:1.1rem;"><?= $rank_icons[$i] ?? '#'.($i+1) ?></td>
                        <td style="font-weight:600;color:var(--deep-navy);"><?= htmlspecialchars($c['name']) ?></td>
                        <td style="color:var(--slate);"><?= htmlspecialchars($c['party']) ?></td>
                        <td><strong><?= number_format($c['votes']) ?></strong></td>
                        <td><?= $pct ?>%</td>
                        <td>
                            <?php if ($i === 0 && $total_votes > 0): ?>
                            <span class="badge badge-success">🟢 Leading</span>
                            <?php elseif ($i === 1): ?>
                            <span class="badge badge-neutral">🥈 Runner-up</span>
                            <?php else: ?>
                            <span class="badge badge-neutral">#<?= $i+1 ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if ($total_votes > 0): ?>
                    <tr style="background:var(--page-bg);font-weight:700;">
                        <td colspan="3">Total</td>
                        <td><?= number_format($total_votes) ?> real votes</td>
                        <td>100%</td>
                        <td></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Demo votes reminder -->
        <?php if ($demo_votes_total > 0): ?>
        <div style="margin-top:1rem;padding:10px 14px;background:rgba(83,58,253,0.06);border-radius:var(--r-btn);font-size:0.8rem;color:var(--purple);border:1px solid rgba(83,58,253,0.15);">
            🎮 <strong><?= number_format($demo_votes_total) ?> demo votes</strong> exist for this election but are NOT included above.
            <a href="simulation.php?election=<?= $filter_election ?>" style="color:var(--purple);font-weight:700;margin-left:4px;">View Demo Results →</a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div style="text-align:center;font-size:0.72rem;color:var(--slate);padding:1rem 0;">
        © 2025 VoteMatrix · Subhan Nadaf · J J Magdum College of Engineering · AI & DS
    </div>

</div>
</div>

<script>
<?php if ($total_votes > 0 && !empty($candidates)): ?>
const labels = <?= json_encode(array_column($candidates,'name')) ?>;
const votes  = <?= json_encode(array_column($candidates,'votes')) ?>;
const colors = <?= json_encode(array_slice($colors, 0, count($candidates))) ?>;

// Pie Chart
new Chart(document.getElementById('pieChart'), {
    type: 'doughnut',
    data: {
        labels,
        datasets: [{
            data: votes,
            backgroundColor: colors,
            borderWidth: 3,
            borderColor: '#fff',
            hoverOffset: 8
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom', labels: { font:{size:11}, padding:12 } },
            tooltip: { callbacks: { label: c => {
                const t = c.dataset.data.reduce((a,b)=>a+b,0);
                return c.label+': '+c.parsed+' real votes ('+Math.round(c.parsed/t*100)+'%)';
            }}}
        }
    }
});

// Bar Chart
new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
        labels,
        datasets: [{
            label: 'Real Votes',
            data: votes,
            backgroundColor: colors,
            borderRadius: 6,
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { stepSize: 1 } },
            x: { grid: { display: false } }
        }
    }
});
<?php endif; ?>
</script>

</body>
</html>
