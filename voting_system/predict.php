<?php
require_once 'includes/db.php';

// Get ALL open/paused elections
$all_elections_res = mysqli_query($conn, "SELECT * FROM elections WHERE status IN ('open','paused') ORDER BY id DESC");
$all_elections = [];
while ($e = mysqli_fetch_assoc($all_elections_res)) $all_elections[] = $e;

// Selected election
$selected_id = isset($_GET['election']) ? intval($_GET['election']) : ($all_elections[0]['id'] ?? 0);
$election = null;
foreach ($all_elections as $e) { if ($e['id'] == $selected_id) { $election = $e; break; } }

// Get data for selected election
$candidates = []; $total_votes = 0;
if ($election) {
    $res = mysqli_query($conn, "SELECT * FROM candidates WHERE election_id={$election['id']} ORDER BY votes DESC");
    while ($c = mysqli_fetch_assoc($res)) { $candidates[] = $c; $total_votes += $c['votes']; }
}

// Voter stats
$total_voters   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM voters"))['c'];
$voted_count    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM voters WHERE has_voted=1"))['c'];
$remaining      = $total_voters - $voted_count;
$turnout        = $total_voters > 0 ? round($voted_count / $total_voters * 100) : 0;

// Prediction logic
$predicted_turnout = min(100, round($turnout * 1.15 + rand(2, 8)));
$confidence        = min(98, max(55, 55 + ($total_votes * 2)));

// Projected votes based on current trend
$projected = [];
foreach ($candidates as $c) {
    $share = $total_votes > 0 ? $c['votes'] / $total_votes : 1 / max(1, count($candidates));
    $extra = round($remaining * $share * ($predicted_turnout / 100));
    $projected[$c['id']] = $c['votes'] + $extra;
}

// Peak voting hour (IST)
$peak_row = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT HOUR(CONVERT_TZ(voted_at,'+00:00','+05:30')) as hr, COUNT(*) as cnt
     FROM votes GROUP BY hr ORDER BY cnt DESC LIMIT 1"));

$colors = ['#0A1628','#1B3A6B','#0D7A4E','#C0392B','#E67E22','#8e44ad'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vote Prediction — VoteMatrix</title>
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
        <li><a href="results.php" class="nav-link">📊 Live Results</a></li>
        <li><a href="verify.php" class="nav-link">🔍 Verify</a></li>
        <li><a href="index.php" class="nav-link btn-nav">Login to Vote</a></li>
    </ul>
</nav>

<div class="page-wrapper" style="max-width:960px;">
    <div class="page-header">
        <div class="page-title">🔮 Election Predictions</div>
        <div class="page-subtitle">AI-powered statistical analysis based on current voting trends</div>
    </div>

    <div class="alert alert-gold">
        <span>⚠️</span> These are statistical predictions only. Official results declared after voting closes.
    </div>

    <!-- ELECTION SWITCHER -->
    <?php if (count($all_elections) > 1): ?>
    <div style="background:var(--navy); border-radius:var(--radius-lg); padding:14px 18px; margin-bottom:1.5rem; display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
        <span style="color:var(--gold); font-size:0.82rem; font-weight:600; white-space:nowrap;">🔮 Select Election:</span>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php foreach ($all_elections as $ae):
                $is_active = $ae['id'] == $selected_id;
                $ae_votes  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as t FROM candidates WHERE election_id={$ae['id']}"))['t'] ?? 0;
            ?>
            <a href="predict.php?election=<?= $ae['id'] ?>"
               style="padding:7px 16px; border-radius:20px; text-decoration:none; font-size:0.85rem; font-weight:600; transition:all 0.2s; display:inline-flex; align-items:center; gap:6px;
               background:<?= $is_active ? 'linear-gradient(135deg,var(--gold),var(--gold-light))' : 'rgba(255,255,255,0.1)' ?>;
               color:<?= $is_active ? 'var(--navy)' : 'var(--gray-200)' ?>;
               border:<?= $is_active ? 'none' : '1px solid rgba(255,255,255,0.2)' ?>;">
                🗳️ <?= htmlspecialchars($ae['title']) ?>
                <span style="background:rgba(0,0,0,0.15); padding:1px 7px; border-radius:10px; font-size:0.72rem;"><?= $ae_votes ?> votes</span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!$election || empty($candidates)): ?>
    <div class="card" style="text-align:center; padding:3rem;">
        <div style="font-size:3rem; margin-bottom:1rem;">📊</div>
        <h3 style="font-family:'Playfair Display',serif; color:var(--navy); margin-bottom:0.5rem;">No Data Yet</h3>
        <p style="color:var(--gray-400);">Predictions appear once voting begins.</p>
    </div>

    <?php elseif ($total_votes == 0): ?>
    <div class="card" style="text-align:center; padding:3rem;">
        <div style="font-size:3rem; margin-bottom:1rem;">⏳</div>
        <h3 style="font-family:'Playfair Display',serif; color:var(--navy); margin-bottom:0.5rem;">Waiting for Votes</h3>
        <p style="color:var(--gray-400);">Predictions will appear once first votes are cast in <strong><?= htmlspecialchars($election['title']) ?></strong>.</p>
    </div>

    <?php else:
        $leader = $candidates[0];
        $lpct   = round($leader['votes'] / $total_votes * 100);
        $runner = $candidates[1] ?? null;
        $margin = $runner ? $leader['votes'] - $runner['votes'] : $leader['votes'];
        $can_still_change = $margin <= $remaining;
    ?>

    <!-- Prediction Leader Card -->
    <div class="prediction-card" style="margin-bottom:1.5rem;">
        <div style="position:relative; z-index:1;">
            <div class="prediction-label">🏆 Predicted Winner — <?= htmlspecialchars($election['title']) ?></div>
            <div class="prediction-winner"><?= htmlspecialchars($leader['name']) ?></div>
            <div class="prediction-sub"><?= htmlspecialchars($leader['party']) ?> · <?= $leader['votes'] ?> votes · <?= $lpct ?>% share</div>

            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:1rem; margin-top:1.5rem;">
                <div style="background:rgba(255,255,255,0.1); border-radius:10px; padding:1rem; text-align:center;">
                    <div style="font-size:1.8rem; font-weight:700; color:var(--gold);"><?= $confidence ?>%</div>
                    <div style="font-size:0.72rem; color:var(--gray-400); text-transform:uppercase; letter-spacing:0.08em; margin-top:4px;">Confidence</div>
                </div>
                <div style="background:rgba(255,255,255,0.1); border-radius:10px; padding:1rem; text-align:center;">
                    <div style="font-size:1.8rem; font-weight:700; color:var(--gold);"><?= $predicted_turnout ?>%</div>
                    <div style="font-size:0.72px; color:var(--gray-400); text-transform:uppercase; letter-spacing:0.08em; margin-top:4px;">Expected Turnout</div>
                </div>
                <div style="background:rgba(255,255,255,0.1); border-radius:10px; padding:1rem; text-align:center;">
                    <div style="font-size:1.8rem; font-weight:700; color:var(--gold);"><?= $remaining ?></div>
                    <div style="font-size:0.72rem; color:var(--gray-400); text-transform:uppercase; letter-spacing:0.08em; margin-top:4px;">Yet to Vote</div>
                </div>
            </div>

            <div class="prediction-bar" style="margin-top:1.25rem;">
                <div class="prediction-bar-fill" style="width:<?= $confidence ?>%;"></div>
            </div>
            <div style="font-size:0.75rem; color:var(--gray-400); margin-top:6px;">Prediction confidence: <?= $confidence ?>%</div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">

        <!-- Projected Final Results -->
        <div class="card">
            <div class="card-header">📊 Projected Final Results</div>
            <?php $proj_total = array_sum($projected); foreach ($candidates as $i => $c):
                $proj     = $projected[$c['id']] ?? $c['votes'];
                $proj_pct = $proj_total > 0 ? round($proj / $proj_total * 100) : 0;
            ?>
            <div class="result-bar-wrap">
                <div class="result-bar-info">
                    <div>
                        <div class="result-bar-name"><?= htmlspecialchars($c['name']) ?></div>
                        <div class="result-bar-party"><?= htmlspecialchars($c['party']) ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div class="result-bar-votes">~<?= number_format($proj) ?></div>
                        <div style="font-size:0.72rem; color:var(--gray-400);">projected</div>
                    </div>
                </div>
                <div class="result-bar-track">
                    <div class="result-bar-fill" style="width:<?= $proj_pct ?>%; background:<?= $colors[$i % count($colors)] ?>;"></div>
                </div>
                <div class="result-pct"><?= $proj_pct ?>% projected share</div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Smart Analysis -->
        <div class="card">
            <div class="card-header">🧠 Smart Analysis</div>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <div style="background:var(--emerald-pale); border-radius:10px; padding:12px; border-left:4px solid var(--emerald);">
                    <div style="font-weight:600; color:var(--emerald); font-size:0.82rem; margin-bottom:3px;">🏆 Current Leader</div>
                    <div style="font-size:0.88rem; color:var(--gray-700);"><?= htmlspecialchars($leader['name']) ?> leads with <?= $leader['votes'] ?> votes (<?= $lpct ?>%)</div>
                </div>

                <div style="background:var(--off-white); border-radius:10px; padding:12px; border-left:4px solid var(--navy-light);">
                    <div style="font-weight:600; color:var(--navy); font-size:0.82rem; margin-bottom:3px;">📈 Voter Turnout</div>
                    <div style="font-size:0.88rem; color:var(--gray-700);"><?= $voted_count ?> of <?= $total_voters ?> voters participated (<?= $turnout ?>%)</div>
                </div>

                <?php if ($runner): ?>
                <div style="background:var(--gold-pale); border-radius:10px; padding:12px; border-left:4px solid var(--gold);">
                    <div style="font-weight:600; color:#8B6914; font-size:0.82rem; margin-bottom:3px;">📊 Vote Gap</div>
                    <div style="font-size:0.88rem; color:var(--gray-700);">
                        <?= htmlspecialchars($leader['name']) ?> leads <?= htmlspecialchars($runner['name']) ?> by <strong><?= $margin ?> votes</strong>.
                        <?= $can_still_change ? '⚠️ Result could still change!' : '✅ Lead is safe.' ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($peak_row): ?>
                <div style="background:var(--off-white); border-radius:10px; padding:12px; border-left:4px solid var(--navy-light);">
                    <div style="font-weight:600; color:var(--navy); font-size:0.82rem; margin-bottom:3px;">⏰ Peak Voting Time (IST)</div>
                    <div style="font-size:0.88rem; color:var(--gray-700);">Most votes came at <strong><?= date('g:00 A', mktime($peak_row['hr'], 0, 0)) ?> IST</strong> (<?= $peak_row['cnt'] ?> votes)</div>
                </div>
                <?php endif; ?>

                <div style="background:var(--red-pale); border-radius:10px; padding:12px; border-left:4px solid var(--red);">
                    <div style="font-weight:600; color:var(--red); font-size:0.82rem; margin-bottom:3px;">🔮 Final Prediction</div>
                    <div style="font-size:0.88rem; color:var(--gray-700);">Expected turnout: <?= $predicted_turnout ?>%. <strong><?= htmlspecialchars($leader['name']) ?></strong> is the likely winner.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Comparison Chart -->
    <div class="card">
        <div class="card-header">📊 Current vs Projected Votes — <?= htmlspecialchars($election['title']) ?></div>
        <canvas id="compareChart" style="max-height:300px;"></canvas>
    </div>

    <?php endif; ?>

    <!-- ALL ELECTIONS SUMMARY at bottom -->
    <?php if (count($all_elections) > 1): ?>
    <div class="card">
        <div class="card-header">🗳️ All Elections — Quick Summary</div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:1rem;">
            <?php foreach ($all_elections as $ae):
                $ae_cands = mysqli_query($conn, "SELECT * FROM candidates WHERE election_id={$ae['id']} ORDER BY votes DESC LIMIT 1");
                $ae_leader = mysqli_fetch_assoc($ae_cands);
                $ae_total  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as t FROM candidates WHERE election_id={$ae['id']}"))['t'] ?? 0;
                $ae_voters = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM votes WHERE election_id={$ae['id']}"))['c'];
            ?>
            <div style="background:var(--off-white); border-radius:var(--radius); padding:1.25rem; border:1px solid var(--gray-100); <?= $ae['id']==$selected_id ? 'border-color:var(--gold); background:var(--gold-pale);' : '' ?>">
                <div style="font-size:0.8rem; font-weight:700; color:var(--navy); margin-bottom:8px; text-transform:uppercase; letter-spacing:0.05em;"><?= htmlspecialchars($ae['title']) ?></div>
                <div style="font-size:0.82rem; color:var(--gray-500); margin-bottom:6px;">Total votes: <strong><?= $ae_total ?></strong></div>
                <?php if ($ae_leader): ?>
                <div style="font-size:0.82rem; color:var(--emerald); font-weight:600;">🏆 Leading: <?= htmlspecialchars($ae_leader['name']) ?> (<?= $ae_leader['votes'] ?> votes)</div>
                <?php else: ?>
                <div style="font-size:0.82rem; color:var(--gray-400);">No votes yet</div>
                <?php endif; ?>
                <a href="predict.php?election=<?= $ae['id'] ?>" style="display:inline-block; margin-top:10px; font-size:0.78rem; color:var(--navy-light); font-weight:600; text-decoration:none;">View Prediction →</a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
<?php if (!empty($candidates) && $total_votes > 0): ?>
const labels   = <?= json_encode(array_column($candidates, 'name')) ?>;
const current  = <?= json_encode(array_column($candidates, 'votes')) ?>;
const projected = <?= json_encode(array_values($projected)) ?>;
const colors   = <?= json_encode(array_slice($colors, 0, count($candidates))) ?>;

new Chart(document.getElementById('compareChart'), {
    type: 'bar',
    data: {
        labels,
        datasets: [
            { label: 'Current Votes', data: current, backgroundColor: colors.map(c => c + '99'), borderRadius: 6, borderWidth: 0 },
            { label: 'Projected Final', data: projected, backgroundColor: colors, borderRadius: 6, borderWidth: 0 }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { stepSize: 1 } },
            x: { grid: { display: false } }
        }
    }
});
<?php endif; ?>
</script>

<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
