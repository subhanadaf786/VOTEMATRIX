<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

// Get all elections
$elections_res = mysqli_query($conn, "SELECT * FROM elections ORDER BY id DESC");
$elections = [];
while ($e = mysqli_fetch_assoc($elections_res)) $elections[] = $e;

$selected_id = isset($_GET['election']) ? intval($_GET['election']) : ($elections[0]['id'] ?? 0);
$election = null;
foreach ($elections as $e) { if ($e['id'] == $selected_id) { $election = $e; break; } }

// Get candidates
$candidates = [];
if ($election) {
    $res = mysqli_query($conn, "SELECT * FROM candidates WHERE election_id={$election['id']} AND is_nota=0 ORDER BY id ASC");
    while ($c = mysqli_fetch_assoc($res)) $candidates[] = $c;
}

$msg = ''; $msg_type = '';

// ============ HANDLE ACTIONS ============

// Generate demo voters
if (isset($_POST['generate_demo_voters'])) {
    $count = min(intval($_POST['voter_count']), 200);
    $pass  = password_hash('demo123', PASSWORD_DEFAULT);
    $demo_names = ['Aarav Shah','Priya Patel','Rohan Mehta','Sneha Joshi','Arjun Singh','Ananya Kumar','Vikram Nair','Kavya Reddy','Rahul Sharma','Pooja Gupta','Aditya Verma','Ishaan Bose','Divya Menon','Karan Malhotra','Riya Das','Siddharth Rao','Nisha Agarwal','Varun Tiwari','Meera Iyer','Arnav Bajaj','Tanvi Desai','Akash Pandey','Swati Mishra','Nikhil Jain','Simran Kaur','Harsh Thakur','Ritu Saxena','Manish Sinha','Anjali Dubey','Rajesh Yadav','Deepika Chaudhary','Suresh Nayak','Shweta Bhatt','Pankaj Patil','Komal Shukla','Vivek Srivastava','Neha Bansal','Saurabh Kapoor','Pallavi Agarwal','Gaurav Rastogi','Aditi Tripathi','Mohit Chauhan','Ruhi Oberoi','Sachin Pillai','Priyanka Vora','Abhinav Sethi','Ritika Ghosh','Sameer Kulkarni','Disha Naik','Chirag Parekh'];
    shuffle($demo_names);
    $created = 0;
    for ($i = 0; $i < $count; $i++) {
        $vid  = 'DEMO' . rand(10000, 99999);
        $name = ($demo_names[$i % count($demo_names)]) . ' (Demo)';
        $email = 'demo'.rand(100,999).'@demo.local';
        $exists = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM voters WHERE voter_id='$vid'"));
        if (!$exists) {
            $stmt = mysqli_prepare($conn, "INSERT INTO voters (voter_id,full_name,email,password) VALUES (?,?,?,?)");
            mysqli_stmt_bind_param($stmt,"ssss",$vid,$name,$email,$pass);
            mysqli_stmt_execute($stmt);
            $created++;
        }
    }
    $msg = "$created demo voters created!"; $msg_type = "success";
}

// Reset demo votes only
if (isset($_POST['reset_demo'])) {
    $eid = intval($_POST['election_id']);
    // Delete demo votes
    mysqli_query($conn, "DELETE FROM votes WHERE election_id=$eid AND is_demo=1");
    // Reset demo_votes on candidates
    mysqli_query($conn, "UPDATE candidates SET demo_votes=0 WHERE election_id=$eid");
    // Reset demo voter flags
    mysqli_query($conn, "UPDATE voters SET has_voted=0,voted_for=NULL,voted_at=NULL WHERE voter_id LIKE 'DEMO%'");
    $msg = "Demo votes reset!"; $msg_type = "success";
}

// Reset real votes only
if (isset($_POST['reset_real'])) {
    $eid = intval($_POST['election_id']);
    mysqli_query($conn, "DELETE FROM votes WHERE election_id=$eid AND is_demo=0");
    mysqli_query($conn, "UPDATE candidates SET votes=0 WHERE election_id=$eid");
    mysqli_query($conn, "UPDATE voters SET has_voted=0,voted_for=NULL,voted_at=NULL WHERE voter_id NOT LIKE 'DEMO%'");
    $msg = "Real votes reset!"; $msg_type = "success";
}

// AJAX: Simulate demo vote
if (isset($_POST['simulate_vote'])) {
    $eid   = intval($_POST['election_id']);
    $batch = min(intval($_POST['batch'] ?? 1), 10);

    // Get demo voters who haven't voted in this election
    $dvs = mysqli_query($conn,
        "SELECT v.id FROM voters v
         WHERE v.voter_id LIKE 'DEMO%'
         AND v.id NOT IN (SELECT voter_id FROM votes WHERE election_id=$eid AND is_demo=1)
         ORDER BY RAND() LIMIT $batch");

    // Get current demo vote counts for weighting
    $cands_arr = [];
    $cr = mysqli_query($conn,"SELECT id,demo_votes FROM candidates WHERE election_id=$eid AND is_nota=0");
    while($c=mysqli_fetch_assoc($cr)) $cands_arr[]=$c;

    if (empty($cands_arr)) { echo json_encode(['success'=>false,'msg'=>'No candidates']); exit(); }

    $voted = 0;
    while ($dv = mysqli_fetch_assoc($dvs)) {
        // Weighted random toward leader
        $weights=[]; $total_w=0;
        foreach($cands_arr as $ci=>$c){
            $w=max(1,$c['demo_votes']+rand(1,8));
            $weights[]=$w; $total_w+=$w;
        }
        $rand=rand(1,$total_w); $cum=0; $chosen=$cands_arr[0];
        foreach($cands_arr as $ci=>$c){$cum+=$weights[$ci];if($rand<=$cum){$chosen=$c;break;}}

        $vid=$dv['id']; $cid=$chosen['id'];
        $receipt='DEMO'.strtoupper(substr(md5(uniqid(rand(),true)),0,6));
        $now=date('Y-m-d H:i:s');

        // Insert DEMO vote with is_demo=1
        $vstmt=mysqli_prepare($conn,"INSERT IGNORE INTO votes (election_id,voter_id,candidate_id,receipt_id,is_demo,voted_at) VALUES (?,?,?,?,1,?)");
        mysqli_stmt_bind_param($vstmt,"iiiss",$eid,$vid,$cid,$receipt,$now);
        mysqli_stmt_execute($vstmt);

        // Update DEMO_VOTES only (not real votes column)
        mysqli_query($conn,"UPDATE candidates SET demo_votes=demo_votes+1 WHERE id=$cid");

        // Update demo voter flag
        mysqli_query($conn,"UPDATE voters SET has_voted=1,voted_for=$cid,voted_at='$now' WHERE id=$vid");

        // Refresh weights
        $cands_arr=[];
        $cr2=mysqli_query($conn,"SELECT id,demo_votes FROM candidates WHERE election_id=$eid AND is_nota=0");
        while($c2=mysqli_fetch_assoc($cr2))$cands_arr[]=$c2;

        $voted++;
    }

    // Return updated DEMO results
    $results=[]; $demo_total=0;
    $res2=mysqli_query($conn,"SELECT id,name,party,photo,demo_votes FROM candidates WHERE election_id=$eid AND is_nota=0 ORDER BY demo_votes DESC");
    while($r=mysqli_fetch_assoc($res2)){$results[]=$r;$demo_total+=$r['demo_votes'];}

    $demo_remaining=mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) as c FROM voters v
         WHERE v.voter_id LIKE 'DEMO%'
         AND v.id NOT IN (SELECT voter_id FROM votes WHERE election_id=$eid AND is_demo=1)"))['c'];

    $total_demo_voters=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters WHERE voter_id LIKE 'DEMO%'"))['c'];

    echo json_encode([
        'success'        => true,
        'voted'          => $voted,
        'demo_total'     => $demo_total,
        'results'        => $results,
        'demo_remaining' => $demo_remaining,
        'total_demo'     => $total_demo_voters,
        'complete'       => $demo_remaining === 0
    ]);
    exit();
}

// Get current stats
$total_demo_voters = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters WHERE voter_id LIKE 'DEMO%'"))['c'];
$total_real_voters = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters WHERE voter_id NOT LIKE 'DEMO%'"))['c'];

// REAL votes stats
$real_votes_total = 0; $real_cands = []; $real_voted = 0;
if ($election) {
    $rr = mysqli_query($conn,"SELECT * FROM candidates WHERE election_id={$election['id']} AND is_nota=0 ORDER BY votes DESC");
    while($c=mysqli_fetch_assoc($rr)){$real_cands[]=$c;$real_votes_total+=$c['votes'];}
    $real_voted = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(DISTINCT voter_id) as c FROM votes WHERE election_id={$election['id']} AND is_demo=0"))['c'];
}

// DEMO votes stats
$demo_votes_total = 0; $demo_cands = []; $demo_voted_count = 0;
if ($election) {
    $dr = mysqli_query($conn,"SELECT *,demo_votes as dvotes FROM candidates WHERE election_id={$election['id']} AND is_nota=0 ORDER BY demo_votes DESC");
    while($c=mysqli_fetch_assoc($dr)){$demo_cands[]=$c;$demo_votes_total+=$c['demo_votes'];}
    $demo_voted_count = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(DISTINCT voter_id) as c FROM votes WHERE election_id={$election['id']} AND is_demo=1"))['c'];
}

$colors = ['#533afd','#ea2261','#15be53','#f96bee','#9b6829','#1c1e54'];
function getInitials($n){$p=explode(' ',$n);return strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):''));}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Simulation Mode — VoteMatrix</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<style>
/* Mode Toggle */
.mode-switcher{display:flex;background:var(--dark-navy);border-radius:var(--r-nav);padding:6px;gap:6px;margin-bottom:1.5rem;border:1px solid rgba(83,58,253,0.25);}
.mode-btn{flex:1;padding:12px 20px;border-radius:var(--r-btn);border:none;font-family:var(--font-body);font-size:0.9rem;font-weight:700;cursor:pointer;transition:all 0.3s;color:var(--slate);}
.mode-btn.real.active{background:linear-gradient(135deg,var(--success),#11a648);color:white;box-shadow:0 4px 15px rgba(21,190,83,0.4);}
.mode-btn.demo.active{background:linear-gradient(135deg,var(--purple),var(--purple-hover));color:white;box-shadow:0 4px 15px rgba(83,58,253,0.4);}
.mode-btn:not(.active){background:rgba(255,255,255,0.05);}
.mode-btn:not(.active):hover{background:rgba(255,255,255,0.1);color:white;}

/* Mode Panels */
.mode-panel{display:none;}
.mode-panel.active{display:block;}

/* Result bars */
.r-bar-wrap{margin-bottom:14px;}
.r-bar-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;}
.r-bar-name{font-size:0.88rem;font-weight:600;color:white;}
.r-bar-votes{font-size:0.85rem;font-weight:700;color:white;}
.r-bar-track{height:12px;background:rgba(255,255,255,0.1);border-radius:20px;overflow:hidden;}
.r-bar-fill{height:100%;border-radius:20px;transition:width 0.8s cubic-bezier(0.16,1,0.3,1);}
.r-bar-pct{font-size:0.7rem;color:var(--slate);margin-top:3px;}

/* Rank badge */
.rank-chip{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;font-size:0.7rem;font-weight:800;flex-shrink:0;}

/* Ticker */
.ticker{font-family:'Courier New',monospace;font-size:0.75rem;color:var(--purple-light);height:100px;overflow-y:auto;background:rgba(0,0,0,0.3);border-radius:var(--r-btn);padding:8px;border:1px solid rgba(83,58,253,0.2);}
.tick-line{padding:2px 0;border-bottom:1px solid rgba(255,255,255,0.04);animation:tickIn 0.3s ease;}
@keyframes tickIn{from{opacity:0;transform:translateX(-5px)}to{opacity:1;transform:translateX(0)}}

/* Speed btn */
.spd{padding:5px 12px;border-radius:var(--r-btn);border:1.5px solid rgba(255,255,255,0.15);background:transparent;color:var(--slate);font-size:0.78rem;font-weight:600;cursor:pointer;transition:all 0.2s;}
.spd.active,.spd:hover{background:var(--purple);color:white;border-color:var(--purple);}

/* Winner Animation */
.winner-overlay{position:fixed;inset:0;background:rgba(6,27,49,0.96);z-index:9999;display:flex;align-items:center;justify-content:center;opacity:0;pointer-events:none;transition:opacity 0.5s;}
.winner-overlay.show{opacity:1;pointer-events:all;}
.winner-box{text-align:center;max-width:560px;padding:3rem 2rem;position:relative;}
.winner-trophy-big{font-size:5rem;animation:trophyBounce 0.8s cubic-bezier(0.36,0.07,0.19,0.97) forwards;}
@keyframes trophyBounce{0%{transform:scale(0) rotate(-10deg);opacity:0}60%{transform:scale(1.2) rotate(5deg)}100%{transform:scale(1) rotate(0);opacity:1}}
.winner-name-big{font-family:var(--font-heading);font-size:2.5rem;font-weight:800;color:white;margin:1rem 0 0.5rem;animation:slideUpFade 0.6s 0.3s both;}
.winner-party-big{font-size:1rem;color:var(--purple-light);animation:slideUpFade 0.6s 0.5s both;}
.winner-stats-row{display:flex;justify-content:center;gap:2rem;margin:1.5rem 0;animation:slideUpFade 0.6s 0.7s both;}
.winner-stat{text-align:center;}
.winner-stat-num{font-family:var(--font-heading);font-size:2rem;font-weight:800;color:var(--purple-light);}
.winner-stat-label{font-size:0.72rem;color:var(--slate);text-transform:uppercase;letter-spacing:0.1em;}
@keyframes slideUpFade{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
.confetti-piece{position:absolute;width:8px;height:8px;border-radius:2px;animation:confettiFall linear forwards;}
@keyframes confettiFall{0%{transform:translateY(-20px) rotate(0deg);opacity:1}100%{transform:translateY(600px) rotate(720deg);opacity:0}}
.winner-badge-mode{display:inline-block;padding:4px 16px;border-radius:20px;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;margin-bottom:1rem;}
.winner-badge-mode.real{background:rgba(21,190,83,0.2);color:#4ade80;border:1px solid rgba(21,190,83,0.4);}
.winner-badge-mode.demo{background:rgba(83,58,253,0.2);color:var(--purple-light);border:1px solid rgba(83,58,253,0.4);}
.mode-indicator{display:inline-flex;align-items:center;gap:8px;padding:6px 16px;border-radius:20px;font-size:0.78rem;font-weight:700;margin-bottom:1rem;}
.mode-indicator.real{background:rgba(21,190,83,0.15);color:#4ade80;border:1px solid rgba(21,190,83,0.3);}
.mode-indicator.demo{background:rgba(83,58,253,0.15);color:var(--purple-light);border:1px solid rgba(83,58,253,0.3);}
</style>
</head>
<body>

<!-- WINNER OVERLAY (hidden by default) -->
<div class="winner-overlay" id="winnerOverlay">
    <div class="winner-box" id="winnerBox">
        <div id="winnerBadgeMode" class="winner-badge-mode real">Real Mode Winner</div>
        <div class="winner-trophy-big">🏆</div>
        <div class="winner-name-big" id="winnerNameBig">—</div>
        <div class="winner-party-big" id="winnerPartyBig">—</div>
        <div class="winner-stats-row">
            <div class="winner-stat"><div class="winner-stat-num" id="winnerVotes">0</div><div class="winner-stat-label">Total Votes</div></div>
            <div class="winner-stat"><div class="winner-stat-num" id="winnerPct">0%</div><div class="winner-stat-label">Vote Share</div></div>
            <div class="winner-stat"><div class="winner-stat-num" id="winnerMargin">0</div><div class="winner-stat-label">Lead Margin</div></div>
        </div>
        <button onclick="closeWinner()" style="padding:12px 32px;border-radius:var(--r-btn);background:var(--purple);color:white;border:none;font-weight:700;font-size:0.95rem;cursor:pointer;margin-top:1rem;">
            Close Results
        </button>
    </div>
</div>

<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php"><div class="brand-icon">🗳️</div><div class="brand-text"><div class="brand-name">VoteMatrix</div><div class="brand-sub">AI &amp; DS · JJ Magdum</div></div></a>
    <ul class="navbar-nav">
        <li id="currentModeBadge"><span class="mode-indicator real">🟢 Real Mode</span></li>
        <li><a href="../results.php" class="nav-link" target="_blank">🌐 Public</a></li>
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
        <li><a href="results.php"><span class="nav-icon">📈</span> Results</a></li>
        <li><a href="report.php"><span class="nav-icon">🧾</span> Report</a></li>
        <li><a href="simulation.php" class="active"><span class="nav-icon">🎮</span> Simulation</a></li>
        <li><a href="system-health.php"><span class="nav-icon">⚙️</span> System Health</a></li>
        <li><a href="settings.php"><span class="nav-icon">🔧</span> Settings</a></li>
    </ul>
    <div class="sidebar-stats">
        <div class="s-label">Mode Stats</div>
        <div class="s-row"><span>Real Voters</span><span class="s-val"><?=$total_real_voters?></span></div>
        <div class="s-row"><span>Demo Voters</span><span class="s-val"><?=$total_demo_voters?></span></div>
        <div class="s-row"><span>Real Voted</span><span class="s-val"><?=$real_voted?></span></div>
        <div class="s-row"><span>Demo Voted</span><span class="s-val"><?=$demo_voted_count?></span></div>
    </div>
</div>

<div class="sidebar-content">
    <div class="page-header">
        <span class="section-label">Fully Separated Mode</span>
        <div class="page-title">🎮 Election Simulation</div>
        <div class="page-subtitle">Real votes and Demo votes are <strong>completely separate</strong> · Switch between modes below</div>
    </div>

    <?php if($msg): ?>
    <div class="alert alert-<?=$msg_type?>"><span><?=$msg_type==='success'?'✅':'⚠️'?></span> <?=htmlspecialchars($msg)?></div>
    <?php endif; ?>

    <!-- Election Selector -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:1.5rem;padding:12px 16px;background:var(--brand-dark);border-radius:var(--r-nav);border:1px solid rgba(83,58,253,0.2);align-items:center;">
        <span style="font-size:0.72rem;color:var(--purple-light);font-weight:700;text-transform:uppercase;letter-spacing:0.1em;">Election:</span>
        <?php foreach($elections as $ae): ?>
        <a href="simulation.php?election=<?=$ae['id']?>"
           style="padding:7px 16px;border-radius:var(--r-btn);text-decoration:none;font-size:0.83rem;font-weight:600;
           background:<?=$ae['id']==$selected_id?'var(--purple)':'rgba(255,255,255,0.07)'?>;
           color:<?=$ae['id']==$selected_id?'white':'var(--purple-light)'?>;
           border:1px solid <?=$ae['id']==$selected_id?'var(--purple)':'rgba(83,58,253,0.2)'?>;">
            🗳️ <?=htmlspecialchars($ae['title'])?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- ======================== MODE SWITCHER ======================== -->
    <div class="mode-switcher">
        <button class="mode-btn real active" id="realModeBtn" onclick="switchMode('real')">
            🟢 Real Mode — Actual Voter Results
        </button>
        <button class="mode-btn demo" id="demoModeBtn" onclick="switchMode('demo')">
            🎮 Demo Mode — Simulation Results
        </button>
    </div>

    <!-- ======================== REAL MODE PANEL ======================== -->
    <div class="mode-panel active" id="realPanel">
        <div style="background:rgba(21,190,83,0.08);border:1px solid rgba(21,190,83,0.25);border-radius:var(--r-nav);padding:10px 16px;margin-bottom:1.5rem;display:flex;align-items:center;gap:10px;">
            <span style="font-size:1.1rem;">🟢</span>
            <div>
                <div style="font-weight:700;color:var(--success);font-size:0.88rem;">Real Mode — Official Election Data</div>
                <div style="font-size:0.78rem;color:var(--slate);">Showing only real voter votes. Demo votes are completely excluded.</div>
            </div>
        </div>

        <!-- Real Stats -->
        <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:1.5rem;">
            <div class="stat-card success"><div class="stat-icon">🗳️</div><div class="stat-label">Real Votes</div><div class="stat-value"><?=number_format($real_votes_total)?></div></div>
            <div class="stat-card"><div class="stat-icon">✅</div><div class="stat-label">Real Voted</div><div class="stat-value"><?=$real_voted?></div></div>
            <div class="stat-card"><div class="stat-icon">👥</div><div class="stat-label">Real Voters</div><div class="stat-value"><?=$total_real_voters?></div></div>
            <div class="stat-card warning"><div class="stat-icon">📈</div><div class="stat-label">Turnout</div><div class="stat-value"><?=$total_real_voters>0?round($real_voted/$total_real_voters*100):0?>%</div></div>
        </div>

        <!-- Real Winner Banner -->
        <?php if(!empty($real_cands)&&$real_votes_total>0):$rw=$real_cands[0];$rwpct=round($rw['votes']/$real_votes_total*100);?>
        <div class="winner-banner" style="margin-bottom:1.5rem;">
            <div class="winner-trophy">🏆</div>
            <div><div class="winner-title">🟢 Real Mode — Leading Candidate</div><div class="winner-name"><?=htmlspecialchars($rw['name'])?></div><div class="winner-sub"><?=htmlspecialchars($rw['party'])?> · <?=$rw['votes']?> real votes</div></div>
            <div class="winner-pct"><div class="winner-pct-num"><?=$rwpct?>%</div><div class="winner-pct-label">vote share</div></div>
        </div>
        <?php elseif($real_votes_total==0): ?>
        <div class="alert alert-info"><span>ℹ️</span> No real votes cast yet. Real voters need to login and vote at <a href="../vote.php" style="color:var(--purple);font-weight:600;">vote.php</a></div>
        <?php endif; ?>

        <!-- Real Results Bars -->
        <div class="card">
            <div class="card-header">📊 Real Vote Results <span style="font-size:0.75rem;font-weight:400;color:var(--slate);">Demo votes NOT included</span></div>
            <?php foreach($real_cands as $ri=>$c):$cpct=$real_votes_total>0?round($c['votes']/$real_votes_total*100):0;?>
            <div class="result-bar-wrap">
                <div class="result-bar-info">
                    <div class="result-bar-left">
                        <?php if(!empty($c['photo'])&&$c['photo']!=='default.png'&&file_exists("../assets/uploads/candidates/".$c['photo'])): ?>
                        <img src="../assets/uploads/candidates/<?=htmlspecialchars($c['photo'])?>" class="result-candidate-avatar" style="object-fit:cover;">
                        <?php else: ?>
                        <div class="result-candidate-avatar" style="background:<?=$colors[$ri%count($colors)]?>;"><?=getInitials($c['name'])?></div>
                        <?php endif; ?>
                        <div>
                            <div class="result-bar-name"><?=htmlspecialchars($c['name'])?> <?php if($ri===0&&$real_votes_total>0):?><span class="badge badge-success" style="font-size:0.6rem;">🟢 Leading</span><?php endif;?></div>
                            <div class="result-bar-party"><?=htmlspecialchars($c['party'])?></div>
                        </div>
                    </div>
                    <div style="text-align:right;"><div class="result-bar-votes"><?=$c['votes']?> votes</div><div style="font-size:0.72rem;color:var(--slate);">real only</div></div>
                </div>
                <div class="result-bar-track"><div class="result-bar-fill" style="width:<?=$cpct?>%;background:<?=$colors[$ri%count($colors)]?>;"></div></div>
                <div class="result-pct"><?=$cpct?>%</div>
            </div>
            <?php endforeach; ?>
            <?php if(empty($real_cands)):?><div style="text-align:center;padding:2rem;color:var(--slate);">No candidates found.</div><?php endif;?>
        </div>

        <!-- Real Mode Reset -->
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <form method="POST"><input type="hidden" name="election_id" value="<?=$selected_id?>">
            <button type="submit" name="reset_real" class="btn btn-danger btn-sm" onclick="return confirm('Reset ALL real votes? This cannot be undone!')">🔄 Reset Real Votes</button></form>
            <?php if(!empty($real_cands)&&$real_votes_total>0): ?>
            <button onclick="showWinner('real')" class="btn btn-success btn-sm">🏆 Declare Real Winner</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- ======================== DEMO MODE PANEL ======================== -->
    <div class="mode-panel" id="demoPanel">
        <div style="background:rgba(83,58,253,0.1);border:1px solid rgba(83,58,253,0.3);border-radius:var(--r-nav);padding:10px 16px;margin-bottom:1.5rem;display:flex;align-items:center;gap:10px;">
            <span style="font-size:1.1rem;">🎮</span>
            <div>
                <div style="font-weight:700;color:var(--purple-light);font-size:0.88rem;">Demo Mode — Simulation Only</div>
                <div style="font-size:0.78rem;color:var(--slate);">All data here is fake. Real results are completely unaffected.</div>
            </div>
        </div>

        <!-- Setup Row -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
            <!-- Generate Demo Voters -->
            <div class="card" style="background:var(--brand-dark);border-color:rgba(83,58,253,0.2);">
                <div class="card-header" style="color:white;border-color:rgba(255,255,255,0.1);">👥 Step 1 — Generate Demo Voters</div>
                <p style="font-size:0.82rem;color:var(--slate);margin-bottom:1rem;">Create fake voters (IDs start with DEMO). They never mix with real voters.</p>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label" style="color:var(--purple-light);">Number of Demo Voters</label>
                        <input type="number" name="voter_count" class="form-control" value="20" min="1" max="200">
                    </div>
                    <button type="submit" name="generate_demo_voters" class="btn btn-primary btn-block">👥 Generate Demo Voters</button>
                </form>
                <div style="margin-top:10px;padding:10px;background:rgba(83,58,253,0.1);border-radius:var(--r-btn);font-size:0.78rem;color:var(--purple-light);">
                    Currently: <strong><?=$total_demo_voters?></strong> demo voters · <strong><?=$demo_voted_count?></strong> voted
                </div>
            </div>

            <!-- Simulation Controls -->
            <div class="card" style="background:var(--brand-dark);border-color:rgba(83,58,253,0.2);">
                <div class="card-header" style="color:white;border-color:rgba(255,255,255,0.1);">⚡ Step 2 — Run Simulation</div>
                <!-- Demo Stats -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:1rem;">
                    <div style="background:rgba(255,255,255,0.05);border-radius:var(--r-btn);padding:10px;text-align:center;">
                        <div style="font-family:var(--font-heading);font-size:1.5rem;font-weight:800;color:white;" id="demoTotalVotes"><?=$demo_votes_total?></div>
                        <div style="font-size:0.65rem;color:var(--slate);text-transform:uppercase;letter-spacing:0.08em;margin-top:2px;">Demo Votes</div>
                    </div>
                    <div style="background:rgba(255,255,255,0.05);border-radius:var(--r-btn);padding:10px;text-align:center;">
                        <div style="font-family:var(--font-heading);font-size:1.5rem;font-weight:800;color:white;" id="demoRemaining"><?=$total_demo_voters-$demo_voted_count?></div>
                        <div style="font-size:0.65rem;color:var(--slate);text-transform:uppercase;letter-spacing:0.08em;margin-top:2px;">Remaining</div>
                    </div>
                </div>
                <!-- Speed -->
                <div style="display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;">
                    <span style="font-size:0.72rem;color:var(--slate);align-self:center;">Speed:</span>
                    <button class="spd active" onclick="setSpeed(1,2000,'1x',this)">1x</button>
                    <button class="spd" onclick="setSpeed(3,1200,'3x',this)">3x</button>
                    <button class="spd" onclick="setSpeed(5,700,'5x',this)">5x</button>
                    <button class="spd" onclick="setSpeed(10,350,'10x',this)">10x</button>
                </div>
                <!-- Controls -->
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button onclick="startSim()" id="startBtn" style="padding:9px 20px;border-radius:var(--r-btn);border:none;background:var(--success);color:white;font-weight:700;font-size:0.85rem;cursor:pointer;">▶ Start</button>
                    <button onclick="pauseSim()" id="pauseBtn" disabled style="padding:9px 20px;border-radius:var(--r-btn);border:none;background:var(--warning);color:white;font-weight:700;font-size:0.85rem;cursor:pointer;opacity:0.5;">⏸ Pause</button>
                    <button onclick="voteOnce()" style="padding:9px 16px;border-radius:var(--r-btn);border:1.5px solid rgba(83,58,253,0.4);background:transparent;color:var(--purple-light);font-weight:600;font-size:0.82rem;cursor:pointer;">+1 Vote</button>
                </div>
                <!-- Progress -->
                <div style="margin-top:12px;">
                    <div style="height:6px;background:rgba(255,255,255,0.08);border-radius:20px;overflow:hidden;">
                        <div id="progressBar" style="height:6px;background:var(--purple);border-radius:20px;width:<?=$total_demo_voters>0?round($demo_voted_count/$total_demo_voters*100):0?>%;transition:width 0.5s;"></div>
                    </div>
                    <div style="font-size:0.72rem;color:var(--slate);margin-top:4px;" id="progressTxt"><?=$demo_voted_count?>/<?=$total_demo_voters?> demo voters voted</div>
                </div>
            </div>
        </div>

        <!-- Live Demo Results -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
            <!-- Demo bars -->
            <div style="background:var(--brand-dark);border:1px solid rgba(83,58,253,0.2);border-radius:var(--r-nav);padding:1.25rem;">
                <div style="font-size:0.65rem;color:var(--purple-light);text-transform:uppercase;letter-spacing:0.12em;font-weight:700;margin-bottom:1rem;">🎮 Live Demo Results</div>
                <div id="demoBars">
                    <?php foreach($demo_cands as $di=>$c):$dpct=$demo_votes_total>0?round($c['demo_votes']/$demo_votes_total*100):0;?>
                    <div class="r-bar-wrap" id="demoBar_<?=$c['id']?>">
                        <div class="r-bar-top">
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div style="font-size:1rem;"><?=['🥇','🥈','🥉','4️⃣','5️⃣','6️⃣'][$di]??($di+1).'.'?></div>
                                <div class="r-bar-name"><?=htmlspecialchars($c['name'])?></div>
                            </div>
                            <div>
                                <span class="r-bar-votes" id="dv_<?=$c['id']?>"><?=$c['demo_votes']?></span>
                                <span style="font-size:0.7rem;color:var(--slate);"> votes</span>
                            </div>
                        </div>
                        <div class="r-bar-track"><div class="r-bar-fill" id="db_<?=$c['id']?>" style="width:<?=$dpct?>%;background:<?=$colors[$di%count($colors)]?>;"></div></div>
                        <div class="r-bar-pct" id="dp_<?=$c['id']?>"><?=$dpct?>%</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Ticker + Pie -->
            <div style="display:flex;flex-direction:column;gap:1rem;">
                <div style="background:var(--brand-dark);border:1px solid rgba(83,58,253,0.2);border-radius:var(--r-nav);padding:1.25rem;">
                    <div style="font-size:0.65rem;color:var(--purple-light);text-transform:uppercase;letter-spacing:0.1em;font-weight:700;margin-bottom:8px;">📡 Vote Feed</div>
                    <div class="ticker" id="voteTicker"><div class="tick-line" style="color:var(--success);">● Ready. Press Start to simulate.</div></div>
                </div>
                <div style="background:var(--brand-dark);border:1px solid rgba(83,58,253,0.2);border-radius:var(--r-nav);padding:1.25rem;">
                    <canvas id="demoPie" style="max-height:180px;"></canvas>
                </div>
            </div>
        </div>

        <!-- Demo Controls -->
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <form method="POST" style="display:inline;">
                <input type="hidden" name="election_id" value="<?=$selected_id?>">
                <button type="submit" name="reset_demo" class="btn btn-danger btn-sm" onclick="return confirm('Reset all demo votes?')">🔄 Reset Demo</button>
            </form>
            <button onclick="showWinner('demo')" class="btn btn-primary btn-sm" id="declareWinnerBtn" <?=$demo_votes_total==0?'disabled style="opacity:0.5;"':''?>>🏆 Declare Demo Winner</button>
            <div style="font-size:0.75rem;color:var(--slate);align-self:center;padding:0 8px;">
                ⚠️ Demo data never affects real results
            </div>
        </div>
    </div>

</div>
</div>

<footer class="vm-footer">
    <div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div>
    <div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved</div>
</footer>

<script>
const ELECTION_ID = <?=$selected_id?>;
let simInterval = null, simRunning = false, simBatch = 1, simDelay = 2000;
let currentMode = 'real';

// Candidate data for JS
const candIds   = <?=json_encode(array_column($demo_cands,'id'))?>;
const candNames = <?=json_encode(array_column($demo_cands,'name'))?>;
const candColors= <?=json_encode(array_slice($colors,0,count($demo_cands)))?>;
let demoPieChart = null;

// Init pie chart
function initDemoPie(data) {
    const ctx = document.getElementById('demoPie');
    if (!ctx) return;
    if (demoPieChart) demoPieChart.destroy();
    demoPieChart = new Chart(ctx, {
        type: 'doughnut',
        data: { labels: candNames, datasets: [{ data, backgroundColor: candColors, borderWidth: 2, borderColor: 'rgba(0,0,0,0.3)', hoverOffset: 6 }] },
        options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { color: '#b9b9f9', font: { size: 10 }, padding: 8 } } } }
    });
}
initDemoPie(<?=json_encode(array_column($demo_cands,'demo_votes'))?>);

// Mode switch
function switchMode(mode) {
    currentMode = mode;
    pauseSim();
    document.getElementById('realPanel').classList.toggle('active', mode==='real');
    document.getElementById('demoPanel').classList.toggle('active', mode==='demo');
    document.getElementById('realModeBtn').classList.toggle('active', mode==='real');
    document.getElementById('demoModeBtn').classList.toggle('active', mode==='demo');
    const badge = document.getElementById('currentModeBadge');
    badge.innerHTML = mode==='real'
        ? '<span class="mode-indicator real">🟢 Real Mode</span>'
        : '<span class="mode-indicator demo">🎮 Demo Mode</span>';
}

// Speed control
function setSpeed(batch, delay, label, btn) {
    simBatch = batch; simDelay = delay;
    document.querySelectorAll('.spd').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    if (simRunning) { pauseSim(); startSim(); }
}

// Ticker
function addTick(msg, color='#b9b9f9') {
    const t = document.getElementById('voteTicker');
    if (!t) return;
    const line = document.createElement('div');
    line.className = 'tick-line';
    line.style.color = color;
    const time = new Date().toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:true});
    line.textContent = `[${time}] ${msg}`;
    t.insertBefore(line, t.firstChild);
    if (t.children.length > 60) t.removeChild(t.lastChild);
}

// Update demo UI
function updateDemoUI(results, demoTotal, demoRemaining, totalDemo) {
    document.getElementById('demoTotalVotes').textContent = demoTotal;
    document.getElementById('demoRemaining').textContent = demoRemaining;
    const pct = totalDemo > 0 ? Math.round((totalDemo - demoRemaining) / totalDemo * 100) : 0;
    document.getElementById('progressBar').style.width = pct + '%';
    document.getElementById('progressTxt').textContent = (totalDemo-demoRemaining) + '/' + totalDemo + ' demo voters voted';

    let pieData = [];
    results.forEach(c => {
        const cpct = demoTotal > 0 ? Math.round(c.demo_votes / demoTotal * 100) : 0;
        const barEl = document.getElementById('db_' + c.id);
        const votEl = document.getElementById('dv_' + c.id);
        const pctEl = document.getElementById('dp_' + c.id);
        if (barEl) barEl.style.width = cpct + '%';
        if (votEl) votEl.textContent = c.demo_votes;
        if (pctEl) pctEl.textContent = cpct + '%';
        pieData.push(c.demo_votes);
    });
    if (demoPieChart) { demoPieChart.data.datasets[0].data = pieData; demoPieChart.update('none'); }
    const declareBtn = document.getElementById('declareWinnerBtn');
    if (declareBtn) { declareBtn.disabled = demoTotal === 0; declareBtn.style.opacity = demoTotal===0?'0.5':'1'; }
}

// Simulate one batch
function doSimVote() {
    const fd = new FormData();
    fd.append('simulate_vote', '1');
    fd.append('election_id', ELECTION_ID);
    fd.append('batch', simBatch);
    fetch('simulation.php?election=' + ELECTION_ID, { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        if (!data.success) { addTick('⚠️ ' + (data.msg||'Error'), '#ea2261'); return; }
        if (data.voted === 0) {
            addTick('✅ All demo voters have voted!', '#15be53');
            pauseSim();
            if (data.complete) setTimeout(()=>showWinner('demo'), 1000);
            return;
        }
        updateDemoUI(data.results, data.demo_total, data.demo_remaining, data.total_demo);
        const leader = data.results[0];
        const lpct = data.demo_total > 0 ? Math.round(leader.demo_votes/data.demo_total*100) : 0;
        addTick(`🗳️ ${data.voted} vote(s) — ${leader.name} leads at ${lpct}%`);
        if (data.complete) { addTick(`🏆 Done! ${leader.name} wins!`, '#15be53'); pauseSim(); setTimeout(()=>showWinner('demo'),1000); }
    })
    .catch(err => addTick('❌ Error: '+err.message,'#ea2261'));
}

function startSim() {
    if (simRunning) return;
    simRunning = true;
    document.getElementById('startBtn').disabled = true;
    document.getElementById('startBtn').style.opacity = '0.5';
    document.getElementById('pauseBtn').disabled = false;
    document.getElementById('pauseBtn').style.opacity = '1';
    addTick('▶ Simulation started!', '#15be53');
    doSimVote();
    simInterval = setInterval(doSimVote, simDelay);
}

function pauseSim() {
    if (simInterval) { clearInterval(simInterval); simInterval = null; }
    simRunning = false;
    const sb = document.getElementById('startBtn'), pb = document.getElementById('pauseBtn');
    if (sb) { sb.disabled = false; sb.style.opacity = '1'; }
    if (pb) { pb.disabled = true; pb.style.opacity = '0.5'; }
    if (simRunning) addTick('⏸ Paused', '#f59e0b');
}

function voteOnce() {
    const fd = new FormData();
    fd.append('simulate_vote','1'); fd.append('election_id',ELECTION_ID); fd.append('batch','1');
    fetch('simulation.php?election='+ELECTION_ID,{method:'POST',body:fd}).then(r=>r.json()).then(data=>{
        if(data.success){updateDemoUI(data.results,data.demo_total,data.demo_remaining,data.total_demo);addTick('🖱️ 1 manual vote cast','#533afd');}
    });
}

// Show Winner with animation
function showWinner(mode) {
    const overlay = document.getElementById('winnerOverlay');
    const badge   = document.getElementById('winnerBadgeMode');

    let winner = null, total = 0, runner = null;

    if (mode === 'real') {
        // Get real winner from PHP data
        const realCands = <?=json_encode($real_cands)?>;
        if (!realCands.length || realCands[0].votes === 0) { alert('No real votes yet!'); return; }
        winner = realCands[0]; total = <?=$real_votes_total?>; runner = realCands[1]||null;
        badge.className = 'winner-badge-mode real';
        badge.textContent = '🟢 Real Mode Winner';
    } else {
        // Get demo winner from current state via API
        fetch('simulation.php?election='+ELECTION_ID, {method:'POST', body: (() => { const f=new FormData(); f.append('get_demo_results','1'); f.append('election_id',ELECTION_ID); return f; })()})
        .then(r=>r.text()).then(()=>{
            // Use last known demo data
            const demoCands = <?=json_encode($demo_cands)?>;
            if (!demoCands.length || demoCands[0].demo_votes === 0) { alert('No demo votes yet! Run simulation first.'); return; }
            winner = demoCands[0]; total = <?=$demo_votes_total?>; runner = demoCands[1]||null;
            badge.className = 'winner-badge-mode demo';
            badge.textContent = '🎮 Demo Mode Winner';
            displayWinner(winner, total, runner, overlay);
        });
        return;
    }
    displayWinner(winner, total, runner, overlay);
}

function displayWinner(winner, total, runner, overlay) {
    const pct    = total > 0 ? Math.round(winner.votes/total*100) : (winner.demo_votes ? Math.round(winner.demo_votes/total*100) : 0);
    const realV  = winner.votes || winner.demo_votes || 0;
    const margin = runner ? (realV - (runner.votes||runner.demo_votes||0)) : realV;

    document.getElementById('winnerNameBig').textContent  = winner.name;
    document.getElementById('winnerPartyBig').textContent = winner.party;
    document.getElementById('winnerVotes').textContent    = realV;
    document.getElementById('winnerPct').textContent      = pct + '%';
    document.getElementById('winnerMargin').textContent   = margin;

    overlay.classList.add('show');
    launchConfetti();
    playWinSound();
}

function closeWinner() {
    document.getElementById('winnerOverlay').classList.remove('show');
}

function launchConfetti() {
    const box = document.getElementById('winnerBox');
    const confColors = ['#533afd','#f96bee','#15be53','#ea2261','#f59e0b','#ffffff'];
    for (let i = 0; i < 60; i++) {
        const piece = document.createElement('div');
        piece.className = 'confetti-piece';
        piece.style.cssText = `
            left:${Math.random()*100}%;
            top:0;
            background:${confColors[Math.floor(Math.random()*confColors.length)]};
            width:${4+Math.random()*8}px;
            height:${4+Math.random()*8}px;
            animation-duration:${1.5+Math.random()*2}s;
            animation-delay:${Math.random()*0.5}s;
        `;
        document.getElementById('winnerOverlay').appendChild(piece);
        setTimeout(()=>piece.remove(), 4000);
    }
}

function playWinSound() {
    try {
        const ctx = new (window.AudioContext||window.webkitAudioContext)();
        const melody = [523,659,784,1047,784,1047,1319];
        melody.forEach((freq,i) => {
            const osc=ctx.createOscillator(), gain=ctx.createGain();
            osc.connect(gain); gain.connect(ctx.destination);
            osc.frequency.value=freq; osc.type='sine';
            gain.gain.setValueAtTime(0.2,ctx.currentTime+i*0.15);
            gain.gain.exponentialRampToValueAtTime(0.001,ctx.currentTime+i*0.15+0.4);
            osc.start(ctx.currentTime+i*0.15);
            osc.stop(ctx.currentTime+i*0.15+0.4);
        });
    } catch(e){}
}

// Close overlay on backdrop click
document.getElementById('winnerOverlay').addEventListener('click', function(e){
    if(e.target===this) closeWinner();
});
</script>

</body>
</html>
