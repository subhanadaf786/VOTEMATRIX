<?php
require_once 'includes/db.php';
if (!isset($_SESSION['voter_id'])) { header("Location: index.php"); exit(); }

$voter_id = $_SESSION['voter_id'];
$voter    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM voters WHERE id=$voter_id"));

// Get all open elections
$all_elections_res = mysqli_query($conn, "SELECT * FROM elections WHERE status='open' ORDER BY id DESC");
$all_elections = [];
while ($e = mysqli_fetch_assoc($all_elections_res)) $all_elections[] = $e;

$selected_id = isset($_GET['election']) ? intval($_GET['election']) : ($all_elections[0]['id'] ?? 0);
$election    = null;
foreach ($all_elections as $e) { if ($e['id'] == $selected_id) { $election = $e; break; } }

// Check already voted in THIS election
$already_voted = false;
$receipt_this  = null;
if ($election) {
    $chk = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT receipt_id FROM votes WHERE voter_id=$voter_id AND election_id={$election['id']}"));
    if ($chk) { $already_voted = true; $receipt_this = $chk['receipt_id']; }
}

// Get system settings
$blind_mode    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key='blind_voting_mode'"))['setting_value'] ?? '0';
$randomize     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key='randomize_candidates'"))['setting_value'] ?? '1';
$vote_sound    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key='vote_sound'"))['setting_value'] ?? '1';
$show_influence= mysqli_fetch_assoc(mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key='show_influence_meter'"))['setting_value'] ?? '1';
$nota_enabled  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key='nota_enabled'"))['setting_value'] ?? '1';

$message = ''; $message_type = '';

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['candidate_id'])) {
    if ($already_voted) { $message = "You have already voted in this election!"; $message_type = "danger"; }
    elseif (!$election || $election['status'] !== 'open') { $message = "This election is closed or paused."; $message_type = "warning"; }
    else {
        $candidate_id = intval($_POST['candidate_id']);
        $emotion      = in_array($_POST['emotion'] ?? '', ['happy','neutral','sad']) ? $_POST['emotion'] : null;
        $receipt_id   = 'VT' . strtoupper(substr(md5(uniqid(rand(),true)),0,8));

        // Get vote counts BEFORE this vote (for influence meter)
        $before_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as t FROM candidates WHERE election_id={$election['id']}"))['t'] ?? 0;
        $before_lead  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT votes FROM candidates WHERE election_id={$election['id']} ORDER BY votes DESC LIMIT 1"))['votes'] ?? 0;

        // Update candidate votes
        mysqli_query($conn, "UPDATE candidates SET votes=votes+1 WHERE id=$candidate_id");
        $now = date('Y-m-d H:i:s');

        // Mark voter
        $ustmt = mysqli_prepare($conn, "UPDATE voters SET has_voted=1, voted_for=?, voted_at=? WHERE id=?");
        mysqli_stmt_bind_param($ustmt, "isi", $candidate_id, $now, $voter_id);
        mysqli_stmt_execute($ustmt);

        // Save vote
        $vsql  = "INSERT INTO votes (election_id, voter_id, candidate_id, receipt_id, emotion) VALUES (?,?,?,?,?)";
        $vstmt = mysqli_prepare($conn, $vsql);
        $eid   = $election['id'];
        mysqli_stmt_bind_param($vstmt, "iiiss", $eid, $voter_id, $candidate_id, $receipt_id, $emotion);
        mysqli_stmt_execute($vstmt);

        // Log
        mysqli_query($conn, "INSERT INTO admin_logs (admin_id,admin_name,action,details) VALUES(0,'".mysqli_real_escape_string($conn,$voter['full_name'])."','VOTE_CAST','Voted in: ".mysqli_real_escape_string($conn,$election['title'])."')");

        // Calculate influence
        $after_total  = $before_total + 1;
        $voted_cand   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name,votes FROM candidates WHERE id=$candidate_id"));
        $after_pct    = round($voted_cand['votes'] / $after_total * 100, 1);
        $before_pct   = $before_total > 0 ? round(($voted_cand['votes']-1) / $before_total * 100, 1) : 0;
        $influence    = round($after_pct - $before_pct, 1);

        $_SESSION['receipt_id']      = $receipt_id;
        $_SESSION['voted_for_name']  = $voted_cand['name'];
        $_SESSION['voted_election']  = $election['title'];
        $_SESSION['vote_influence']  = $influence;
        $_SESSION['vote_emotion']    = $emotion;
        header("Location: thank_you.php"); exit();
    }
}

// Get candidates
$colors   = ['#533afd','#1c1e54','#15be53','#ea2261','#f96bee','#9b6829'];
$symbols  = ['★','◆','▲','●','✿','♦'];
$cands    = [];
if ($election) {
    $cstmt = mysqli_prepare($conn, "SELECT * FROM candidates WHERE election_id=? AND is_nota=0");
    mysqli_stmt_bind_param($cstmt,"i",$election['id']);
    mysqli_stmt_execute($cstmt);
    $cres = mysqli_stmt_get_result($cstmt);
    while ($row = mysqli_fetch_assoc($cres)) $cands[] = $row;
    if ($randomize == '1') shuffle($cands); // Randomize order
}

// Get election rules
$rules = [];
if ($election) {
    $rres = mysqli_query($conn, "SELECT rule_text FROM election_rules WHERE election_id={$election['id']}");
    while ($r = mysqli_fetch_assoc($rres)) $rules[] = $r['rule_text'];
}

// Current leading candidate (for influence meter)
$leader_name = '';
$leader_pct  = 0;
if ($election) {
    $total_v = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as t FROM candidates WHERE election_id={$election['id']}"))['t'] ?? 0;
    $lead    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name,votes FROM candidates WHERE election_id={$election['id']} ORDER BY votes DESC LIMIT 1"));
    if ($lead && $total_v > 0) {
        $leader_name = $lead['name'];
        $leader_pct  = round($lead['votes'] / $total_v * 100, 1);
    }
}

function getInitials($n){$p=explode(' ',$n);return strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):''));}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Cast Your Vote — VoteMatrix</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
/* Blind mode overlay */
.blind-overlay { position:absolute;inset:0;background:var(--brand-dark);border-radius:var(--r-nav);display:flex;flex-direction:column;align-items:center;justify-content:center;z-index:5;cursor:pointer;transition:opacity 0.4s; }
.blind-symbol { font-size:2.5rem;margin-bottom:8px; }
.blind-hint { font-size:0.72rem;color:var(--purple-light);text-transform:uppercase;letter-spacing:0.1em; }
.candidate-card { position:relative; }

/* Emotion selector */
.emotion-wrap { display:flex;gap:10px;justify-content:center;margin:1.25rem 0; }
.emotion-btn { width:52px;height:52px;border-radius:50%;border:2px solid var(--border);background:var(--page-bg);font-size:1.6rem;cursor:pointer;transition:all 0.2s;display:flex;align-items:center;justify-content:center; }
.emotion-btn:hover { transform:scale(1.15);border-color:var(--purple); }
.emotion-btn.selected { border-color:var(--purple);background:var(--info-pale);transform:scale(1.2);box-shadow:var(--shadow-focus); }

/* Influence meter */
.influence-bar { height:8px;background:var(--border);border-radius:20px;overflow:hidden;margin-top:6px; }
.influence-fill { height:100%;border-radius:20px;background:var(--purple);transition:width 0.8s ease; }

/* Vote submit animation */
@keyframes voteSuccess { 0%{transform:scale(1)} 50%{transform:scale(1.05)} 100%{transform:scale(1)} }
.vote-submitted { animation:voteSuccess 0.4s ease; }

/* Keyboard shortcut hint */
.kbd { display:inline-block;padding:2px 7px;background:var(--page-bg);border:1px solid var(--border);border-radius:4px;font-size:0.7rem;font-family:monospace;color:var(--dark-slate);box-shadow:0 2px 0 var(--border); }

/* Rules panel */
.rules-panel { background:var(--info-pale);border:1px solid var(--border-soft);border-radius:var(--r-nav);padding:1rem 1.25rem; }
.rule-item { display:flex;gap:10px;align-items:flex-start;padding:5px 0;font-size:0.82rem;color:var(--dark-slate); }
.rule-num { width:20px;height:20px;border-radius:50%;background:var(--purple);color:white;font-size:0.65rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px; }
</style>
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="vote.php">
        <div class="brand-icon">🗳️</div>
        <div class="brand-text"><div class="brand-name">VoteMatrix</div><div class="brand-sub">AI &amp; DS · JJ Magdum</div></div>
    </a>
    <ul class="navbar-nav">
        <?php if($election): ?><li><span class="nav-badge">● Live</span></li><?php endif; ?>
        <li><a href="results.php" class="nav-link">📊 Results</a></li>
        <li><a href="verify.php" class="nav-link">🔍 Verify</a></li>
        <li><a href="profile.php" class="nav-link">👤 <?= htmlspecialchars($_SESSION['voter_name']) ?></a></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<!-- Keyboard shortcut hints -->
<div style="background:var(--brand-dark);padding:6px 1.5rem;display:flex;gap:16px;align-items:center;font-size:0.72rem;color:var(--slate);">
    <span>Shortcuts:</span>
    <span><span class="kbd">V</span> Vote</span>
    <span><span class="kbd">R</span> Results</span>
    <span><span class="kbd">P</span> Predict</span>
    <span><span class="kbd">X</span> Verify</span>
    <span><span class="kbd">Enter</span> Submit</span>
</div>

<div class="page-wrapper" style="max-width:960px;">

    <!-- Election Switcher -->
    <?php if (count($all_elections) > 1): ?>
    <div style="background:var(--brand-dark);border-radius:var(--r-nav);padding:12px 16px;margin-bottom:1.5rem;display:flex;gap:8px;flex-wrap:wrap;align-items:center;border:1px solid rgba(83,58,253,0.2);">
        <span style="font-size:0.72rem;color:var(--purple-light);font-weight:700;text-transform:uppercase;letter-spacing:0.1em;margin-right:4px;">Election:</span>
        <?php foreach($all_elections as $ae):
            $is_active = $ae['id']==$selected_id;
            $voted_here = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM votes WHERE voter_id=$voter_id AND election_id={$ae['id']}"));
        ?>
        <a href="vote.php?election=<?=$ae['id']?>"
           style="padding:7px 16px;border-radius:var(--r-btn);text-decoration:none;font-size:0.83rem;font-weight:600;
           background:<?=$is_active?'var(--purple)':'rgba(255,255,255,0.07)'?>;
           color:<?=$is_active?'white':'var(--purple-light)'?>;
           border:1px solid <?=$is_active?'var(--purple)':'rgba(83,58,253,0.2)'?>;">
            🗳️ <?=htmlspecialchars($ae['title'])?>
            <?php if($voted_here): ?><span style="margin-left:4px;">✅</span><?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Influence Meter (shown before voting) -->
    <?php if ($show_influence=='1' && !$already_voted && $election && $leader_name): ?>
    <div style="background:var(--brand-dark);border-radius:var(--r-nav);padding:1rem 1.5rem;margin-bottom:1.5rem;border:1px solid rgba(83,58,253,0.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <div>
                <div style="font-size:0.65rem;color:var(--purple-light);text-transform:uppercase;letter-spacing:0.12em;font-weight:700;margin-bottom:4px;">📊 Current Leader</div>
                <div style="font-size:0.95rem;font-weight:700;color:white;"><?=htmlspecialchars($leader_name)?> is leading with <span style="color:var(--purple-light);"><?=$leader_pct?>%</span></div>
                <div style="font-size:0.78rem;color:var(--slate);margin-top:3px;">Your vote will influence the result — make it count!</div>
            </div>
            <div style="min-width:140px;">
                <div style="font-size:0.7rem;color:var(--slate);margin-bottom:4px;">Lead percentage</div>
                <div class="influence-bar"><div class="influence-fill" style="width:<?=$leader_pct?>%;"></div></div>
                <div style="font-size:0.72rem;color:var(--purple-light);margin-top:3px;"><?=$leader_pct?>% of votes</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="page-header">
        <span class="section-label">Official Ballot</span>
        <div class="page-title">🗳️ <?=htmlspecialchars($election['title'] ?? 'No Active Election')?></div>
        <div class="page-subtitle"><?=htmlspecialchars($election['description'] ?? '')?></div>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?=$message_type?>"><span><?=$message_type==='danger'?'⚠️':'⏸️'?></span> <?=htmlspecialchars($message)?></div>
    <?php endif; ?>

    <!-- Already Voted -->
    <?php if ($already_voted): ?>
    <div class="card" style="text-align:center;padding:2rem;border:1.5px solid var(--success);">
        <div style="font-size:3rem;margin-bottom:1rem;">✅</div>
        <h3 style="font-family:var(--font-heading);color:var(--deep-navy);margin-bottom:0.5rem;">You have already voted in this election!</h3>
        <p style="color:var(--slate);margin-bottom:1.5rem;">Your vote has been securely recorded.</p>
        <?php
        $other = array_filter($all_elections,function($e)use($voter_id,$conn,$selected_id){
            if($e['id']==$selected_id)return false;
            $c=mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM votes WHERE voter_id=$voter_id AND election_id={$e['id']}"));
            return !$c;
        });
        if(!empty($other)): ?>
        <div class="alert alert-info" style="text-align:left;">
            <span>💡</span> You haven't voted in these elections yet:
            <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;">
                <?php foreach($other as $oe): ?>
                <a href="vote.php?election=<?=$oe['id']?>" class="btn btn-primary btn-sm">🗳️ Vote in: <?=htmlspecialchars($oe['title'])?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
            <a href="results.php" class="btn btn-primary">📊 Live Results</a>
            <a href="verify.php" class="btn btn-ghost">🔍 Verify Vote</a>
        </div>
    </div>

    <?php elseif ($election && $election['status']==='paused'): ?>
    <div class="alert alert-warning"><span>⏸️</span> Voting is currently paused.</div>

    <?php elseif (empty($all_elections)): ?>
    <div class="alert alert-info"><span>ℹ️</span> No active elections found.</div>

    <?php else: ?>

    <!-- Blind Mode Banner -->
    <?php if ($blind_mode=='1'): ?>
    <div class="alert alert-info" style="margin-bottom:1rem;">
        <span>🧠</span> <strong>Blind Voting Mode is ON</strong> — Candidate names are hidden. Click a card to reveal before selecting.
    </div>
    <?php endif; ?>

    <!-- Election Rules -->
    <?php if (!empty($rules)): ?>
    <div class="rules-panel" style="margin-bottom:1.5rem;">
        <div style="font-size:0.78rem;font-weight:700;color:var(--purple);text-transform:uppercase;letter-spacing:0.1em;margin-bottom:10px;">📜 Election Rules</div>
        <?php foreach($rules as $ri=>$rule): ?>
        <div class="rule-item">
            <div class="rule-num"><?=$ri+1?></div>
            <div><?=htmlspecialchars($rule)?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Ballot Form -->
    <div class="card">
        <div class="card-header">
            <span>👥 Select Your Candidate</span>
            <div style="display:flex;gap:8px;align-items:center;">
                <?php if($blind_mode=='1'): ?><span class="badge badge-primary">🧠 Blind Mode</span><?php endif; ?>
                <?php if($randomize=='1'): ?><span class="badge badge-neutral">🔀 Randomized</span><?php endif; ?>
                <span style="font-size:0.78rem;color:var(--slate);">Click to select</span>
            </div>
        </div>

        <form method="POST" id="voteForm">
            <input type="hidden" name="emotion" id="emotionInput" value="">

            <div class="candidates-grid">
                <?php foreach($cands as $ci=>$c): ?>
                <label class="candidate-card" for="cand_<?=$c['id']?>">
                    <div class="selected-check">✓</div>
                    <input type="radio" name="candidate_id" id="cand_<?=$c['id']?>" value="<?=$c['id']?>" required>

                    <?php if($blind_mode=='1'): ?>
                    <!-- Blind Mode: Show symbol first, click to reveal -->
                    <div class="blind-overlay" onclick="revealCandidate(this,event)" title="Click to reveal">
                        <div class="blind-symbol"><?=$symbols[$ci%count($symbols)]?></div>
                        <div class="blind-hint">Click to reveal</div>
                    </div>
                    <?php endif; ?>

                    <?php if(!empty($c['photo'])&&$c['photo']!=='default.png'&&file_exists("assets/uploads/candidates/".$c['photo'])): ?>
                    <img src="assets/uploads/candidates/<?=htmlspecialchars($c['photo'])?>" class="candidate-photo" style="object-fit:cover;">
                    <?php else: ?>
                    <div class="candidate-photo" style="background:<?=$colors[$ci%count($colors)]?>;"><?=getInitials($c['name'])?></div>
                    <?php endif; ?>

                    <div class="candidate-name"><?=htmlspecialchars($c['name'])?></div>
                    <div class="candidate-party"><?=htmlspecialchars($c['party'])?></div>
                    <div class="candidate-bio"><?=htmlspecialchars($c['bio'])?></div>
                </label>
                <?php endforeach; ?>

                <!-- NOTA Option -->
                <?php if($nota_enabled=='1'): ?>
                <?php
                $nota = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT * FROM candidates WHERE election_id={$election['id']} AND is_nota=1 LIMIT 1"));
                if(!$nota){
                    // Auto create NOTA if not exists
                    mysqli_query($conn,"INSERT IGNORE INTO candidates (election_id,name,party,bio,is_nota) VALUES({$election['id']},'NOTA','None of the Above','I do not wish to vote for any of the above candidates.',1)");
                    $nota=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM candidates WHERE election_id={$election['id']} AND is_nota=1 LIMIT 1"));
                }
                if($nota): ?>
                <label class="candidate-card" for="cand_nota" style="border-style:dashed;border-color:var(--slate);">
                    <div class="selected-check">✓</div>
                    <input type="radio" name="candidate_id" id="cand_nota" value="<?=$nota['id']?>" required>
                    <div class="candidate-photo" style="background:var(--slate);font-size:1.5rem;">🚫</div>
                    <div class="candidate-name" style="color:var(--slate);">NOTA</div>
                    <div class="candidate-party">None of the Above</div>
                    <div class="candidate-bio">I do not wish to vote for any candidate</div>
                </label>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Emotion Feedback -->
            <div style="border-top:1px solid var(--border);padding-top:1.25rem;margin-top:0.5rem;text-align:center;">
                <div style="font-size:0.78rem;color:var(--slate);margin-bottom:10px;font-weight:500;">How do you feel about this election? <span style="color:var(--slate);font-weight:400;">(optional)</span></div>
                <div class="emotion-wrap">
                    <button type="button" class="emotion-btn" onclick="selectEmotion('happy',this)" title="Happy">😊</button>
                    <button type="button" class="emotion-btn" onclick="selectEmotion('neutral',this)" title="Neutral">😐</button>
                    <button type="button" class="emotion-btn" onclick="selectEmotion('sad',this)" title="Sad">😞</button>
                </div>
            </div>

            <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:0.5rem;">
                <button type="submit" class="btn btn-primary btn-lg" id="submitBtn" disabled>
                    🗳️ Submit My Vote
                </button>
                <span style="font-size:0.82rem;color:var(--slate);" id="hintText">← Select a candidate first</span>
                <?php if($vote_sound=='1'): ?>
                <span style="font-size:0.72rem;color:var(--slate);">🔊 Sound feedback enabled</span>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="alert alert-info">
        <span>🔒</span> Your vote is anonymous and encrypted. You will receive a Receipt ID to verify anytime. Candidate order is randomized for fairness.
    </div>
    <?php endif; ?>

    <div style="text-align:center;font-size:0.72rem;color:var(--slate);margin-top:1rem;">
        © 2025 VoteMatrix · Developed by Subhan Nadaf · J J Magdum College of Engineering · AI & DS
    </div>
</div>

<!-- Vote Success Sound (Web Audio API) -->
<script>
// ---- Keyboard Shortcuts ----
document.addEventListener('keydown', e => {
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
    switch(e.key.toLowerCase()) {
        case 'v': window.location.href = 'vote.php'; break;
        case 'r': window.location.href = 'results.php'; break;
        case 'p': window.location.href = 'predict.php'; break;
        case 'x': window.location.href = 'verify.php'; break;
        case 'enter': document.getElementById('submitBtn')?.click(); break;
    }
});

// ---- Candidate Selection ----
document.querySelectorAll('input[type="radio"]').forEach(r => {
    r.addEventListener('change', () => {
        document.querySelectorAll('.candidate-card').forEach(c => c.classList.remove('selected'));
        r.closest('.candidate-card').classList.add('selected');
        document.getElementById('submitBtn').disabled = false;
        document.getElementById('hintText').textContent = '✓ Ready to submit';
        document.getElementById('hintText').style.color = 'var(--success)';
    });
});

// ---- Blind Mode Reveal ----
function revealCandidate(overlay, e) {
    e.preventDefault();
    e.stopPropagation();
    overlay.style.opacity = '0';
    setTimeout(() => overlay.style.display = 'none', 400);
}

// ---- Emotion Selection ----
function selectEmotion(val, btn) {
    document.querySelectorAll('.emotion-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    document.getElementById('emotionInput').value = val;
}

// ---- Vote Sound (Web Audio) ----
<?php if($vote_sound=='1'): ?>
function playVoteSound() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const notes = [523, 659, 784, 1047]; // C5 E5 G5 C6
        notes.forEach((freq, i) => {
            const osc  = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain); gain.connect(ctx.destination);
            osc.frequency.value = freq;
            osc.type = 'sine';
            gain.gain.setValueAtTime(0.15, ctx.currentTime + i*0.12);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i*0.12 + 0.3);
            osc.start(ctx.currentTime + i*0.12);
            osc.stop(ctx.currentTime + i*0.12 + 0.3);
        });
    } catch(e) {}
}
<?php endif; ?>

// ---- Form Submit ----
document.getElementById('voteForm')?.addEventListener('submit', function(e) {
    if (!confirm('Are you sure you want to submit your vote? This cannot be undone.')) {
        e.preventDefault(); return;
    }
    <?php if($vote_sound=='1'): ?>playVoteSound();<?php endif; ?>
    const btn = document.getElementById('submitBtn');
    btn.textContent = '⏳ Submitting...';
    btn.disabled = true;
    btn.classList.add('vote-submitted');
});
</script>

</body>
</html>
