<?php
require_once 'includes/db.php';
if (!isset($_SESSION['voter_id'])) { header("Location: index.php"); exit(); }

$receipt_id = $_SESSION['receipt_id'] ?? 'N/A';
$vote_influence = $_SESSION['vote_influence'] ?? 0;
$vote_emotion = $_SESSION['vote_emotion'] ?? null;
$voted_for    = $_SESSION['voted_for_name'] ?? 'Your candidate';
$voter_name   = $_SESSION['voter_name'] ?? '';
$voted_election = $_SESSION['voted_election'] ?? '';

// Get ALL elections (open + paused + closed) to show results
$all_elections_res = mysqli_query($conn, "SELECT * FROM elections ORDER BY id DESC");
$all_elections = [];
while ($e = mysqli_fetch_assoc($all_elections_res)) $all_elections[] = $e;

// Selected election for results tab
$selected_id = isset($_GET['election']) ? intval($_GET['election']) : ($all_elections[0]['id'] ?? 0);
$selected_election = null;
$candidates = [];
$total_votes = 0;

foreach ($all_elections as $e) {
    if ($e['id'] == $selected_id) { $selected_election = $e; break; }
}

if ($selected_election) {
    $res = mysqli_query($conn, "SELECT * FROM candidates WHERE election_id={$selected_election['id']} ORDER BY votes DESC");
    while ($c = mysqli_fetch_assoc($res)) { $candidates[] = $c; $total_votes += $c['votes']; }
}

$colors = ['#0A1628','#1B3A6B','#0D7A4E','#C0392B','#E67E22','#8e44ad'];
function getInitials($n) { $p = explode(' ', $n); return strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):'')); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vote Submitted — VoteMatrix</title>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="vote.php">
        <div class="brand-icon">🗳️</div>
        <div class="brand-text">
            <div class="brand-name">VoteMatrix</div>
            <div class="brand-sub">AI &amp; DS · JJ Magdum</div>
        </div>
    </a>
    <ul class="navbar-nav">
        <li><a href="results.php" class="nav-link">📊 Public Results</a></li>
        <li><a href="verify.php" class="nav-link">🔍 Verify</a></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<div class="page-wrapper" style="max-width:860px;">

    <!-- SUCCESS HEADER -->
    <div style="text-align:center; margin-bottom:2rem; animation:slideUp 0.5s cubic-bezier(0.16,1,0.3,1) forwards;">
        <div style="font-size:4rem; margin-bottom:1rem;">🎉</div>
        <h1 style="font-family:'Playfair Display',serif; font-size:2rem; color:var(--navy); margin-bottom:0.5rem;">Vote Submitted!</h1>
        <p style="color:var(--gray-500);">Thank you <strong><?= htmlspecialchars($voter_name) ?></strong>! Your vote for <strong><?= htmlspecialchars($voted_for) ?></strong> in <strong><?= htmlspecialchars($voted_election) ?></strong> has been recorded.</p>
    </div>

    <!-- RECEIPT CARD -->
    <div class="receipt-card" style="margin-bottom:1.5rem; animation:slideUp 0.5s cubic-bezier(0.16,1,0.3,1) 0.1s both;">
        <div style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.12em; color:var(--gray-400); margin-bottom:0.5rem; font-weight:600;">Your Official Vote Receipt</div>
        <div style="font-size:0.9rem; color:var(--gray-500); margin-bottom:0.5rem;">Save this ID to verify your vote anytime</div>
        <div class="receipt-id"><?= htmlspecialchars($receipt_id) ?></div>
        <div class="receipt-verified">✅ Vote Successfully Recorded</div>
        <div style="margin-top:1.5rem; padding-top:1.5rem; border-top:1px dashed var(--gold); display:grid; grid-template-columns:1fr 1fr 1fr; gap:1rem; font-size:0.82rem;">
            <div><div style="color:var(--gray-400); margin-bottom:3px;">Voter</div><div style="font-weight:600; color:var(--navy);"><?= htmlspecialchars($voter_name) ?></div></div>
            <div><div style="color:var(--gray-400); margin-bottom:3px;">Time</div><div style="font-weight:600; color:var(--navy);"><?= date('H:i, d M Y') ?></div></div>
            <div><div style="color:var(--gray-400); margin-bottom:3px;">Status</div><div style="font-weight:600; color:var(--emerald);">Verified ✓</div></div>
        </div>
    </div>

    <!-- ACTION BUTTONS -->
    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:2rem;">
        <a href="vote.php" class="btn btn-primary">🗳️ Vote in Another Election</a>
        <a href="verify.php" class="btn btn-outline">🔍 Verify My Vote</a>
        <button onclick="window.print()" class="btn btn-outline">🖨️ Print Receipt</button>
        <a href="logout.php" class="btn btn-outline">Logout</a>
    </div>

    <!-- ELECTION RESULTS SWITCHER -->
    <div style="margin-bottom:1.5rem;">
        <h2 style="font-family:'Playfair Display',serif; font-size:1.4rem; color:var(--navy); margin-bottom:1rem;">📊 Live Election Results</h2>

        <!-- Election Tabs -->
        <?php if (count($all_elections) > 1): ?>
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:1.5rem; background:var(--navy); padding:10px 14px; border-radius:var(--radius-lg);">
            <span style="color:var(--gold); font-size:0.82rem; font-weight:600; align-self:center; margin-right:4px;">Switch Election:</span>
            <?php foreach ($all_elections as $ae):
                $is_active = $ae['id'] == $selected_id;
                // Check votes in this election
                $ae_votes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as t FROM candidates WHERE election_id={$ae['id']}"))['t'] ?? 0;
            ?>
            <a href="thank_you.php?election=<?= $ae['id'] ?>"
               style="padding:8px 18px; border-radius:20px; text-decoration:none; font-size:0.85rem; font-weight:600; transition:all 0.2s; display:flex; align-items:center; gap:6px;
               background:<?= $is_active ? 'linear-gradient(135deg,var(--gold),var(--gold-light))' : 'rgba(255,255,255,0.1)' ?>;
               color:<?= $is_active ? 'var(--navy)' : 'var(--gray-200)' ?>;
               border:<?= $is_active ? 'none' : '1px solid rgba(255,255,255,0.2)' ?>;">
                🗳️ <?= htmlspecialchars($ae['title']) ?>
                <span style="background:rgba(0,0,0,0.15); padding:1px 7px; border-radius:10px; font-size:0.72rem;"><?= $ae_votes ?> votes</span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Selected Election Results -->
        <?php if ($selected_election): ?>
        <div class="card" style="animation:fadeIn 0.4s ease;">
            <div class="card-header">
                <div>
                    <span style="font-weight:700; color:var(--navy);"><?= htmlspecialchars($selected_election['title']) ?></span>
                    <span class="badge badge-<?= $selected_election['status']==='open'?'success':($selected_election['status']==='paused'?'warning':'danger') ?>" style="margin-left:8px;"><?= strtoupper($selected_election['status']) ?></span>
                </div>
                <span style="font-size:0.82rem; color:var(--gray-400);">Total: <?= $total_votes ?> votes</span>
            </div>

            <?php if (empty($candidates)): ?>
            <div style="text-align:center; padding:2rem; color:var(--gray-400);">No candidates found for this election.</div>

            <?php elseif ($total_votes == 0): ?>
            <div style="text-align:center; padding:2rem; color:var(--gray-400);">No votes cast yet in this election.</div>

            <?php else: ?>

            <!-- Winner Banner -->
            <?php $w = $candidates[0]; $wpct = round($w['votes']/$total_votes*100); ?>
            <div class="winner-banner" style="margin-bottom:1.25rem;">
                <div class="winner-trophy">🏆</div>
                <div>
                    <div class="winner-title">Currently Leading</div>
                    <div class="winner-name"><?= htmlspecialchars($w['name']) ?></div>
                    <div class="winner-sub"><?= htmlspecialchars($w['party']) ?> · <?= $w['votes'] ?> votes</div>
                </div>
                <div class="winner-pct">
                    <div class="winner-pct-num"><?= $wpct ?>%</div>
                    <div class="winner-pct-label">of votes</div>
                </div>
            </div>

            <!-- Results Bars -->
            <?php foreach ($candidates as $i => $c):
                $pct = $total_votes > 0 ? round($c['votes']/$total_votes*100) : 0;
            ?>
            <div class="result-bar-wrap">
                <div class="result-bar-info">
                    <div class="result-bar-left">
                        <?php if (!empty($c['photo']) && $c['photo'] !== 'default.png' && file_exists("assets/uploads/candidates/".$c['photo'])): ?>
                        <img src="assets/uploads/candidates/<?= htmlspecialchars($c['photo']) ?>" class="result-candidate-avatar" style="object-fit:cover;">
                        <?php else: ?>
                        <div class="result-candidate-avatar" style="background:<?= $colors[$i%count($colors)] ?>;"><?= getInitials($c['name']) ?></div>
                        <?php endif; ?>
                        <div>
                            <div class="result-bar-name">
                                <?= htmlspecialchars($c['name']) ?>
                                <?php if ($i===0): ?><span class="badge badge-gold" style="font-size:0.65rem; margin-left:6px;">Leading</span><?php endif; ?>
                            </div>
                            <div class="result-bar-party"><?= htmlspecialchars($c['party']) ?></div>
                        </div>
                    </div>
                    <div class="result-bar-votes"><?= $c['votes'] ?> votes</div>
                </div>
                <div class="result-bar-track">
                    <div class="result-bar-fill" style="width:<?= $pct ?>%; background:<?= $colors[$i%count($colors)] ?>;"></div>
                </div>
                <div class="result-pct"><?= $pct ?>%</div>
            </div>
            <?php endforeach; ?>

            <!-- Mini Pie Chart -->
            <div style="margin-top:1.5rem; padding-top:1.5rem; border-top:1px solid var(--gray-100);">
                <canvas id="pieChart_<?= $selected_id ?>" style="max-height:220px;"></canvas>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="alert alert-info">
        <span>💡</span> Results update live. Share the public results page with anyone:
        <a href="results.php" style="color:var(--navy); font-weight:600; margin-left:6px;">View Full Results →</a>
    </div>

</div>

<script>
<?php if (!empty($candidates) && $total_votes > 0): ?>
const labels = <?= json_encode(array_column($candidates,'name')) ?>;
const votes  = <?= json_encode(array_column($candidates,'votes')) ?>;
const colors = <?= json_encode(array_slice($colors, 0, count($candidates))) ?>;

new Chart(document.getElementById('pieChart_<?= $selected_id ?>'), {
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
            legend: { position: 'bottom', labels: { font: { size: 12 }, padding: 14 } },
            tooltip: {
                callbacks: {
                    label: function(c) {
                        const t = c.dataset.data.reduce((a,b)=>a+b,0);
                        return c.label + ': ' + c.parsed + ' votes (' + (t>0?Math.round(c.parsed/t*100):0) + '%)';
                    }
                }
            }
        }
    }
});
<?php endif; ?>
</script>

<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
