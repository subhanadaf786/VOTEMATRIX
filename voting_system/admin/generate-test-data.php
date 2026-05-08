<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$msg = ''; $msg_type = '';
$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Generate test voters
if (isset($_POST['generate_voters'])) {
    $count = intval($_POST['count'] ?? 10);
    $count = min(100, max(1, $count));
    $names = ['Aarav Shah','Priya Patel','Rohan Mehta','Ananya Singh','Karan Joshi',
              'Divya Nair','Arjun Reddy','Sneha Gupta','Rahul Verma','Pooja Iyer',
              'Amit Kumar','Riya Sharma','Vikram Rao','Neha Mishra','Siddharth Das',
              'Kavya Pillai','Yash Malhotra','Shreya Banerjee','Aditya Sinha','Meera Nambiar'];
    $added = 0;
    for ($i = 0; $i < $count; $i++) {
        $name = $names[array_rand($names)] . '_' . rand(100,999);
        $vid  = 'DEMO' . str_pad(rand(1,9999), 4, '0', STR_PAD_LEFT);
        $pass = password_hash('demo123', PASSWORD_DEFAULT);
        $check = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM voters WHERE voter_id='".mysqli_real_escape_string($conn,$vid)."'"));
        if (!$check) {
            $stmt = mysqli_prepare($conn,"INSERT INTO voters (voter_id, full_name, password, is_demo) VALUES (?,?,?,1)");
            mysqli_stmt_bind_param($stmt,"sss",$vid,$name,$pass);
            mysqli_stmt_execute($stmt);
            $added++;
        }
    }
    mysqli_query($conn,"INSERT INTO admin_logs (admin_id,admin_name,action,details,ip_address) VALUES ({$_SESSION['admin_id']},'".mysqli_real_escape_string($conn,$_SESSION['admin_name'])."','GENERATE_TEST_VOTERS','Generated $added demo voters','$ip')");
    $msg = "✅ Generated $added demo voters! Password for all: demo123"; $msg_type = "success";
}

// Simulate votes
if (isset($_POST['simulate_votes'])) {
    $election_id = intval($_POST['election_id']);
    $election = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM elections WHERE id=$election_id"));
    if ($election) {
        $cands_res = mysqli_query($conn,"SELECT * FROM candidates WHERE election_id=$election_id AND is_nota=0");
        $cands = [];
        while ($c = mysqli_fetch_assoc($cands_res)) $cands[] = $c;

        $demo_voters = mysqli_query($conn,"SELECT * FROM voters WHERE is_demo=1 AND has_voted=0 LIMIT 50");
        $vote_count = 0;
        while ($dv = mysqli_fetch_assoc($demo_voters)) {
            if (empty($cands)) break;
            $rand_cand = $cands[array_rand($cands)];
            $receipt_id = 'DEMO' . strtoupper(substr(md5(uniqid()),0,6));
            $now = date('Y-m-d H:i:s');
            mysqli_query($conn,"UPDATE candidates SET votes=votes+1 WHERE id={$rand_cand['id']}");
            mysqli_query($conn,"UPDATE voters SET has_voted=1, voted_for={$rand_cand['id']}, voted_at='$now' WHERE id={$dv['id']}");
            $stmt = mysqli_prepare($conn,"INSERT INTO votes (election_id,voter_id,candidate_id,receipt_id) VALUES (?,?,?,?)");
            mysqli_stmt_bind_param($stmt,"iiis",$election_id,$dv['id'],$rand_cand['id'],$receipt_id);
            mysqli_stmt_execute($stmt);
            $vote_count++;
        }
        mysqli_query($conn,"INSERT INTO admin_logs (admin_id,admin_name,action,details,ip_address) VALUES ({$_SESSION['admin_id']},'".mysqli_real_escape_string($conn,$_SESSION['admin_name'])."','SIMULATE_VOTES','Simulated $vote_count votes in election $election_id','$ip')");
        $msg = "✅ Simulated $vote_count demo votes! Results are now updated."; $msg_type = "success";
    } else { $msg = "Election not found."; $msg_type = "danger"; }
}

// Clear demo data
if (isset($_POST['clear_demo'])) {
    mysqli_query($conn,"DELETE FROM votes WHERE voter_id IN (SELECT id FROM voters WHERE is_demo=1)");
    mysqli_query($conn,"UPDATE candidates SET votes=(SELECT COUNT(*) FROM votes WHERE candidate_id=candidates.id)");
    mysqli_query($conn,"UPDATE voters SET has_voted=0, voted_for=NULL, voted_at=NULL WHERE is_demo=1");
    mysqli_query($conn,"DELETE FROM voters WHERE is_demo=1");
    $msg = "✅ All demo data cleared."; $msg_type = "success";
}

$elections_res = mysqli_query($conn,"SELECT * FROM elections WHERE status IN ('open','paused') ORDER BY id DESC");
$elections = []; while($e=mysqli_fetch_assoc($elections_res))$elections[]=$e;

$demo_voters_count = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters WHERE is_demo=1"))['c'];
$demo_voted = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters WHERE is_demo=1 AND has_voted=1"))['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Test Data Generator — VoteMatrix</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php"><div class="brand-logo">🗳️</div><div><div class="brand-name">VoteMatrix</div><div class="brand-tag">Admin</div></div></a>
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
        <li><a href="security.php"><span class="nav-icon">🛡️</span> Security</a></li>
        <li><a href="notifications.php"><span class="nav-icon">🔔</span> Notifications</a></li>
        <li><a href="generate-test-data.php" class="active"><span class="nav-icon">🧪</span> Test Data</a></li>
        <li><a href="report.php"><span class="nav-icon">🧾</span> Report</a></li>
        <li><a href="settings.php"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
</div>
<div class="sidebar-content">
    <div class="page-header">
        <div class="page-badge">🧪 Developer Tools</div>
        <div class="page-title">Test Data Generator</div>
        <div class="page-subtitle">Generate demo voters and simulate votes for testing · Shows developer mindset</div>
    </div>

    <div class="alert alert-warning"><span>⚠️</span> Demo data is marked separately and does not affect real voter counts in reports.</div>

    <?php if ($msg): ?><div class="alert alert-<?=$msg_type?>"><span>✅</span> <?=htmlspecialchars($msg)?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
        <!-- Generate Voters -->
        <div class="card card-purple">
            <div class="card-header">👥 Generate Demo Voters</div>
            <p style="font-size:0.875rem;color:var(--slate);margin-bottom:1rem;">Create fake voter accounts for demonstration. All get password: <code>demo123</code></p>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Number of Voters (max 100)</label>
                    <input type="number" name="count" class="form-control" value="20" min="1" max="100">
                </div>
                <button type="submit" name="generate_voters" class="btn btn-primary">👥 Generate Voters</button>
            </form>
        </div>

        <!-- Simulate Votes -->
        <div class="card card-purple">
            <div class="card-header">🗳️ Simulate Votes (Demo Mode)</div>
            <p style="font-size:0.875rem;color:var(--slate);margin-bottom:1rem;">Auto-cast votes from demo voters. Results update dynamically — great for presentation!</p>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Select Election</label>
                    <select name="election_id" class="form-control" required>
                        <?php if (empty($elections)): ?>
                        <option>No open elections</option>
                        <?php else: ?>
                        <?php foreach($elections as $e): ?><option value="<?=$e['id']?>"><?=htmlspecialchars($e['title'])?></option><?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <button type="submit" name="simulate_votes" class="btn btn-primary" <?=empty($elections)?'disabled':''?>>🎮 Simulate Votes</button>
            </form>
        </div>
    </div>

    <!-- Demo Status -->
    <div class="card">
        <div class="card-header">📊 Demo Data Status</div>
        <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);">
            <div class="stat-card"><span class="stat-icon">👥</span><div class="stat-label">Demo Voters</div><div class="stat-value"><?=$demo_voters_count?></div></div>
            <div class="stat-card success"><span class="stat-icon">✅</span><div class="stat-label">Demo Voted</div><div class="stat-value"><?=$demo_voted?></div></div>
            <div class="stat-card ruby"><span class="stat-icon">⏳</span><div class="stat-label">Demo Pending</div><div class="stat-value"><?=$demo_voters_count-$demo_voted?></div></div>
        </div>
        <form method="POST" style="margin-top:1rem;">
            <button type="submit" name="clear_demo" class="btn btn-danger" onclick="return confirm('Delete all demo data?')">🗑️ Clear All Demo Data</button>
        </form>
    </div>

    <!-- Instructions -->
    <div class="card" style="border-top:3px solid var(--purple);">
        <div class="card-header">📋 How to Use Demo Mode</div>
        <div style="font-size:0.875rem;color:var(--slate);line-height:2;">
            <div><strong style="color:var(--navy);">Step 1</strong> — Generate 20-50 demo voters above</div>
            <div><strong style="color:var(--navy);">Step 2</strong> — Click "Simulate Votes" to auto-vote them</div>
            <div><strong style="color:var(--navy);">Step 3</strong> — Go to Results page to see live charts updating</div>
            <div><strong style="color:var(--navy);">Step 4</strong> — Show your teacher the predictions, charts, and reports!</div>
            <div><strong style="color:var(--navy);">Step 5</strong> — Click "Clear Demo Data" to reset for real voting</div>
        </div>
    </div>
</div>
</div>
<div class="copyright-bar">
    <span>VoteMatrix © 2025 <strong>Subhan Nadaf</strong> · J J Magdum College of Engineering · AI & DS</span>
</div>
</body>
</html>
