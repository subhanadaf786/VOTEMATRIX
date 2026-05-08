<?php
require_once 'includes/db.php';

// Get ALL elections
$all_elections_res = mysqli_query($conn, "SELECT * FROM elections ORDER BY id DESC");
$all_elections = [];
while ($e = mysqli_fetch_assoc($all_elections_res)) $all_elections[] = $e;

// Selected election
$selected_id = isset($_GET['election']) ? intval($_GET['election']) : ($all_elections[0]['id'] ?? 0);
$election = null;
foreach ($all_elections as $e) { if ($e['id'] == $selected_id) { $election = $e; break; } }

// Get candidates for selected election
$candidates = []; $total_votes = 0;
if ($election) {
    $res = mysqli_query($conn, "SELECT * FROM candidates WHERE election_id={$election['id']} ORDER BY votes DESC");
    while ($c = mysqli_fetch_assoc($res)) { $candidates[] = $c; $total_votes += $c['votes']; }
}

// Stats
$total_voters = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM voters"))['c'];
$voted_count  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM voters WHERE has_voted=1"))['c'];
$turnout      = $total_voters > 0 ? round($voted_count / $total_voters * 100) : 0;

// Smart message
$smart_msg = '';
if ($total_votes > 0 && !empty($candidates)) {
    $leader = $candidates[0];
    $lpct   = round($leader['votes'] / $total_votes * 100);
    $smart_msg = "🏆 {$leader['name']} is leading with {$lpct}% of votes.";
    $peak = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT HOUR(CONVERT_TZ(voted_at,'+00:00','+05:30')) as hr, COUNT(*) as cnt
         FROM votes WHERE election_id={$election['id']}
         GROUP BY hr ORDER BY cnt DESC LIMIT 1"));
    if ($peak) $smart_msg .= " Peak voting at " . date('g A', mktime($peak['hr'],0,0)) . " IST.";
}

$colors = ['#533afd','#1c1e54','#15be53','#ea2261','#f96bee','#9b6829'];
function getInitials($n){$p=explode(' ',$n);return strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):''));}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Live Results — VoteMatrix</title>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="index.php">
        <div class="brand-icon">🗳️</div>
        <div class="brand-text">
            <div class="brand-name">VoteMatrix</div>
            <div class="brand-sub">AI &amp; DS · JJ Magdum</div>
        </div>
    </a>
    <ul class="navbar-nav">
        <?php if ($election): ?>
        <li><span class="nav-badge <?= $election['status']==='open'?'':($election['status']==='paused'?'paused':'closed') ?>">
            ● <?= ucfirst($election['status']) ?>
        </span></li>
        <?php endif; ?>
        <li><a href="verify.php" class="nav-link">🔍 Verify</a></li>
        <li><a href="predict.php" class="nav-link">🔮 Predict</a></li>
        <?php if (isset($_SESSION['voter_id'])): ?>
        <li><a href="vote.php" class="nav-link">🗳️ My Ballot</a></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
        <?php else: ?>
        <li><a href="index.php" class="nav-link btn-nav">Login to Vote</a></li>
        <?php endif; ?>
    </ul>
</nav>

<div class="page-wrapper" style="max-width:980px;">

    <!-- Page Header -->
    <div class="page-header" style="display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:10px;">
        <div>
            <span class="section-label">Live Dashboard</span>
            <div class="page-title">📊 Election Results</div>
            <div class="page-subtitle">
                <span class="live-dot"></span>
                Auto-refreshes every 15 seconds · All times in IST
            </div>
        </div>
        <a href="verify.php" class="btn btn-ghost btn-sm">🔍 Verify Your Vote</a>
    </div>

    <!-- Smart Message -->
    <?php if ($smart_msg): ?>
    <div class="alert alert-info"><span>💡</span> <?= htmlspecialchars($smart_msg) ?></div>
    <?php endif; ?>

    <!-- ELECTION SWITCHER — All elections shown as tabs -->
    <?php if (count($all_elections) > 1): ?>
    <div style="background:var(--brand-dark); border-radius:var(--r-nav); padding:14px 18px; margin-bottom:1.5rem; border:1px solid rgba(83,58,253,0.25);">
        <div style="font-size:0.7rem; color:var(--purple-light); font-weight:700; text-transform:uppercase; letter-spacing:0.12em; margin-bottom:10px;">Switch Election</div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php foreach ($all_elections as $ae):
                $is_active  = $ae['id'] == $selected_id;
                $ae_total   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as t FROM candidates WHERE election_id={$ae['id']}"))['t'] ?? 0;
                $ae_leader  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM candidates WHERE election_id={$ae['id']} ORDER BY votes DESC LIMIT 1"));
                $ae_status  = $ae['status'];
            ?>
            <a href="results.php?election=<?= $ae['id'] ?>"
               style="padding:9px 18px; border-radius:var(--r-btn); text-decoration:none; font-size:0.85rem; font-weight:600; transition:all 0.2s; display:inline-flex; align-items:center; gap:8px;
               background:<?= $is_active ? 'var(--purple)' : 'rgba(255,255,255,0.07)' ?>;
               color:<?= $is_active ? 'white' : 'var(--purple-light)' ?>;
               border:1px solid <?= $is_active ? 'var(--purple)' : 'rgba(83,58,253,0.2)' ?>;
               box-shadow:<?= $is_active ? 'var(--shadow-3)' : 'none' ?>;">
                🗳️ <?= htmlspecialchars($ae['title']) ?>
                <span style="background:rgba(0,0,0,0.2); padding:2px 8px; border-radius:10px; font-size:0.7rem;"><?= $ae_total ?> votes</span>
                <span style="font-size:0.65rem; opacity:0.8;"><?= $ae_status === 'open' ? '🟢' : ($ae_status === 'paused' ? '🟡' : '🔴') ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Stats for selected election -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
        <div class="stat-card">
            <div class="stat-icon">🗳️</div>
            <div class="stat-label">Total Votes</div>
            <div class="stat-value"><?= number_format($total_votes) ?></div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon">✅</div>
            <div class="stat-label">Participated</div>
            <div class="stat-value"><?= number_format($voted_count) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-label">Registered</div>
            <div class="stat-value"><?= number_format($total_voters) ?></div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">📈</div>
            <div class="stat-label">Turnout</div>
            <div class="stat-value"><?= $turnout ?>%</div>
        </div>
    </div>

    <!-- Winner Banner -->
    <?php if (!empty($candidates) && $total_votes > 0):
        $w = $candidates[0];
        $wpct = round($w['votes'] / $total_votes * 100);
    ?>
    <div class="winner-banner">
        <div class="winner-trophy">🏆</div>
        <div>
            <div class="winner-title">Currently Leading — <?= htmlspecialchars($election['title']) ?></div>
            <div class="winner-name"><?= htmlspecialchars($w['name']) ?></div>
            <div class="winner-sub"><?= htmlspecialchars($w['party']) ?> · <?= number_format($w['votes']) ?> votes</div>
        </div>
        <div class="winner-pct">
            <div class="winner-pct-num"><?= $wpct ?>%</div>
            <div class="winner-pct-label">of total votes</div>
        </div>
    </div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 320px; gap:1.5rem; align-items:start;">

        <!-- Results Bars -->
        <div class="card">
            <div class="card-header">
                Vote Breakdown
                <span style="font-size:0.78rem; font-weight:400; color:var(--slate);"><?= htmlspecialchars($election['title'] ?? '') ?></span>
            </div>
            <?php if (empty($candidates)): ?>
            <div style="text-align:center; padding:2rem; color:var(--slate);">No candidates found.</div>
            <?php elseif ($total_votes == 0): ?>
            <div style="text-align:center; padding:2rem; color:var(--slate);">No votes cast yet in this election.</div>
            <?php else: ?>
            <?php foreach ($candidates as $i => $c):
                $pct = $total_votes > 0 ? round($c['votes'] / $total_votes * 100) : 0;
            ?>
            <div class="result-bar-wrap">
                <div class="result-bar-info">
                    <div class="result-bar-left">
                        <?php if (!empty($c['photo']) && $c['photo'] !== 'default.png' && file_exists("assets/uploads/candidates/".$c['photo'])): ?>
                        <img src="assets/uploads/candidates/<?= htmlspecialchars($c['photo']) ?>" class="result-candidate-avatar" style="object-fit:cover;">
                        <?php else: ?>
                        <div class="result-candidate-avatar" style="background:<?= $colors[$i % count($colors)] ?>;"><?= getInitials($c['name']) ?></div>
                        <?php endif; ?>
                        <div>
                            <div class="result-bar-name">
                                <?= htmlspecialchars($c['name']) ?>
                                <?php if ($i === 0 && $total_votes > 0): ?>
                                <span class="badge badge-primary" style="font-size:0.62rem; margin-left:6px;">Leading</span>
                                <?php endif; ?>
                            </div>
                            <div class="result-bar-party"><?= htmlspecialchars($c['party']) ?></div>
                        </div>
                    </div>
                    <div class="result-bar-votes"><?= number_format($c['votes']) ?></div>
                </div>
                <div class="result-bar-track">
                    <div class="result-bar-fill" style="width:<?= $pct ?>%; background:<?= $colors[$i % count($colors)] ?>;"></div>
                </div>
                <div class="result-pct"><?= $pct ?>%</div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pie Chart -->
        <div class="card">
            <div class="card-header">Vote Share</div>
            <?php if ($total_votes > 0): ?>
            <canvas id="pieChart" style="max-height:260px;"></canvas>
            <?php else: ?>
            <div style="text-align:center; padding:2rem; color:var(--slate); font-size:0.875rem;">No votes yet</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bar Chart -->
    <?php if ($total_votes > 0): ?>
    <div class="card">
        <div class="card-header">Votes Per Candidate</div>
        <canvas id="barChart" style="max-height:280px;"></canvas>
    </div>
    <?php endif; ?>

    <!-- ALL ELECTIONS QUICK OVERVIEW -->
    <?php if (count($all_elections) > 1): ?>
    <div class="card">
        <div class="card-header">🗳️ All Elections Overview</div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:1rem;">
            <?php foreach ($all_elections as $ae):
                $ae_cands_res = mysqli_query($conn, "SELECT * FROM candidates WHERE election_id={$ae['id']} ORDER BY votes DESC");
                $ae_cands = [];
                $ae_total = 0;
                while ($ac = mysqli_fetch_assoc($ae_cands_res)) { $ae_cands[] = $ac; $ae_total += $ac['votes']; }
                $ae_leader = $ae_cands[0] ?? null;
                $ae_is_selected = $ae['id'] == $selected_id;
            ?>
            <div style="border-radius:var(--r-nav); padding:1.25rem; border:1.5px solid <?= $ae_is_selected ? 'var(--purple)' : 'var(--border)' ?>; background:<?= $ae_is_selected ? 'var(--info-pale)' : 'var(--surface)' ?>;">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                    <div style="font-size:0.82rem; font-weight:700; color:var(--deep-navy);"><?= htmlspecialchars($ae['title']) ?></div>
                    <span class="badge badge-<?= $ae['status']==='open'?'success':($ae['status']==='paused'?'warning':'neutral') ?>"><?= $ae['status'] ?></span>
                </div>
                <div style="font-size:0.8rem; color:var(--slate); margin-bottom:8px;">Total votes: <strong style="color:var(--deep-navy);"><?= $ae_total ?></strong></div>
                <?php if ($ae_leader && $ae_total > 0): $lpct = round($ae_leader['votes']/$ae_total*100); ?>
                <div style="font-size:0.82rem; color:var(--purple); font-weight:600; margin-bottom:10px;">
                    🏆 <?= htmlspecialchars($ae_leader['name']) ?> (<?= $lpct ?>%)
                </div>
                <div style="height:5px; background:var(--border); border-radius:10px; overflow:hidden;">
                    <div style="height:5px; width:<?= $lpct ?>%; background:var(--purple); border-radius:10px;"></div>
                </div>
                <?php else: ?>
                <div style="font-size:0.8rem; color:var(--slate);">No votes yet</div>
                <?php endif; ?>
                <a href="results.php?election=<?= $ae['id'] ?>" style="display:inline-block; margin-top:10px; font-size:0.78rem; color:var(--purple); font-weight:600; text-decoration:none;">View Results →</a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <p style="text-align:center; font-size:0.78rem; color:var(--slate); margin-top:1rem;">
        © 2025 VoteMatrix · Developed by Subhan Nadaf · J J Magdum College of Engineering · AI & DS
    </p>
</div>

<script>
<?php if ($total_votes > 0 && !empty($candidates)): ?>
const labels = <?= json_encode(array_column($candidates,'name')) ?>;
const votes  = <?= json_encode(array_column($candidates,'votes')) ?>;
const colors = <?= json_encode(array_slice($colors, 0, count($candidates))) ?>;

new Chart(document.getElementById('pieChart'), {
    type: 'doughnut',
    data: { labels, datasets: [{ data: votes, backgroundColor: colors, borderWidth: 3, borderColor: '#fff', hoverOffset: 8 }] },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom', labels: { font: { size: 12 }, padding: 14 } },
            tooltip: { callbacks: { label: c => {
                const t = c.dataset.data.reduce((a,b)=>a+b,0);
                return c.label + ': ' + c.parsed + ' (' + (t>0?Math.round(c.parsed/t*100):0) + '%)';
            }}}
        }
    }
});

new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'Votes', data: votes, backgroundColor: colors, borderRadius: 6, borderWidth: 0 }] },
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

// Auto refresh every 15 seconds
setTimeout(() => location.reload(), 15000);
</script>

</body>
</html>
