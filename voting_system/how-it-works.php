<?php require_once 'includes/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>How VoteMatrix Works — J J Magdum College of Engineering</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="index.php">
        <div class="brand-logo">🗳️</div>
        <div><div class="brand-name">VoteMatrix</div><div class="brand-tag">J J Magdum College of Engineering · AI & DS</div></div>
    </a>
    <ul class="navbar-nav">
        <li><a href="results.php" class="nav-link">📊 Results</a></li>
        <li><a href="index.php" class="nav-link btn-nav">Login to Vote</a></li>
    </ul>
</nav>

<div class="page-wrapper" style="max-width:900px;">
    <div class="page-header" style="text-align:center;margin-bottom:3rem;">
        <div class="page-badge">🛡️ Transparency Report</div>
        <div class="page-title" style="font-size:2rem;">How VoteMatrix Ensures Fair Voting</div>
        <div class="page-subtitle">Complete technical explanation of our security and fairness mechanisms</div>
    </div>

    <!-- Vote Flow -->
    <div class="card card-purple" style="margin-bottom:2rem;">
        <div class="card-header">🔄 Complete Vote Journey</div>
        <div class="flow-steps">
            <div class="flow-step done">
                <div class="flow-icon">🔐</div>
                <div class="flow-label">Secure Login</div>
            </div>
            <div class="flow-step done">
                <div class="flow-icon">✅</div>
                <div class="flow-label">Verify Identity</div>
            </div>
            <div class="flow-step done">
                <div class="flow-icon">🗳️</div>
                <div class="flow-label">Cast Vote</div>
            </div>
            <div class="flow-step done">
                <div class="flow-icon">🔒</div>
                <div class="flow-label">Encrypt & Store</div>
            </div>
            <div class="flow-step done">
                <div class="flow-icon">🧾</div>
                <div class="flow-label">Receipt ID</div>
            </div>
            <div class="flow-step done">
                <div class="flow-icon">🔍</div>
                <div class="flow-label">Verify Anytime</div>
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

        <?php
        $sections = [
            ['🔐','One Vote Per Voter','Each voter gets a unique Voter ID. Once they vote, the system marks them as "voted" in the database. Any attempt to vote again is blocked instantly and logged as suspicious activity.','purple'],
            ['🛡️','Fraud Detection','VoteMatrix monitors for suspicious patterns including multiple login failures, same IP voting multiple times, and rapid vote submissions. All threats are logged and shown to the admin in real-time.','ruby'],
            ['🧾','Vote Receipt System','Every vote generates a unique Receipt ID (e.g. VT3F9A2B). Voters can use this ID on the Verify page to confirm their vote was recorded correctly — without revealing anyone else\'s vote.','purple'],
            ['🔍','Complete Audit Trail','Every action in the system is logged — who voted, when, from which IP, and which candidate. Admins can filter and export this data as CSV for full accountability.','ruby'],
            ['⏰','IST Timestamps','All times in VoteMatrix are shown in Indian Standard Time (IST, UTC+5:30). This ensures accurate reporting and eliminates timezone confusion in audit logs.','purple'],
            ['📊','Transparent Results','Results are shown publicly on the Results page with live charts. Anyone can see vote counts and percentages without logging in. Nothing is hidden.','ruby'],
            ['🏆','Auto Declaration','When all voters have voted or the election closes, VoteMatrix automatically declares the winner based on simple majority. No human intervention needed — eliminating bias.','purple'],
            ['🔮','AI Predictions','Using current vote trends and voter turnout data, VoteMatrix predicts the likely winner and expected final turnout. This uses basic statistical modeling (current share × remaining voters).','ruby'],
        ];
        foreach ($sections as $s):
        ?>
        <div class="card" style="border-top:3px solid <?=$s[3]==='purple'?'var(--purple)':'var(--ruby)'?>;">
            <div style="font-size:1.5rem;margin-bottom:8px;"><?=$s[0]?></div>
            <div style="font-family:var(--font-heading);font-size:1rem;font-weight:700;color:var(--navy);margin-bottom:8px;"><?=$s[1]?></div>
            <div style="font-size:0.875rem;color:var(--slate);line-height:1.7;"><?=$s[2]?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tech Stack -->
    <div class="card card-dark" style="margin-top:1rem;">
        <div class="card-header">⚙️ Technology Stack</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;">
            <?php
            $tech = [
                ['PHP 8.2','Backend Logic'],['MySQL','Database'],['Chart.js','Live Charts'],
                ['HTML/CSS','Frontend'],['JavaScript','Interactivity'],['XAMPP','Local Server'],
            ];
            foreach ($tech as $t):
            ?>
            <div style="text-align:center;padding:1rem;background:rgba(83,58,253,0.15);border-radius:var(--r-feat);border:1px solid rgba(83,58,253,0.2);">
                <div style="font-weight:700;color:var(--white);font-size:0.9rem;"><?=$t[0]?></div>
                <div style="font-size:0.75rem;color:var(--purple-light);margin-top:3px;"><?=$t[1]?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Copyright -->
    <div style="text-align:center;padding:2rem;margin-top:1rem;">
        <div style="font-family:var(--font-heading);font-size:1.25rem;color:var(--navy);margin-bottom:8px;">🗳️ VoteMatrix</div>
        <div style="font-size:0.875rem;color:var(--slate);">Developed by <strong>Subhan Nadaf</strong></div>
        <div style="font-size:0.8rem;color:var(--slate);">J J Magdum College of Engineering · AI & DS Department</div>
        <div style="font-size:0.78rem;color:var(--slate);margin-top:4px;">Copyright © 2025 Subhan Nadaf. All Rights Reserved.</div>
        <div style="font-size:0.72rem;color:var(--slate);margin-top:4px;">Unauthorized copying, modification or distribution is strictly prohibited.</div>
    </div>
</div>

<div class="copyright-bar">
    <span>VoteMatrix © 2025 <strong>Subhan Nadaf</strong> · J J Magdum College of Engineering · AI & DS Department · All Rights Reserved</span>
</div>
</body>
</html>
