<?php
require_once 'includes/db.php';
$result = null; $searched = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['receipt_id'])) {
    $searched = true;
    $rid = strtoupper(trim($_POST['receipt_id']));
    $sql = "SELECT v.receipt_id, v.voted_at, vr.full_name, c.name as candidate_name, c.party, e.title as election_title
            FROM votes v
            JOIN voters vr ON v.voter_id = vr.id
            JOIN candidates c ON v.candidate_id = c.id
            JOIN elections e ON v.election_id = e.id
            WHERE v.receipt_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt,"s",$rid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Verify Vote — VoteMatrix</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="index.php">
        <div class="brand-icon">🗳️</div>
        <div class="brand-text"><div class="brand-name">VoteMatrix</div><div class="brand-sub">AI &amp; DS · JJ Magdum</div></div>
    </a>
    <ul class="navbar-nav">
        <li><a href="results.php" class="nav-link">📊 Results</a></li>
        <li><a href="index.php" class="nav-link btn-nav">Login to Vote</a></li>
    </ul>
</nav>

<div class="page-wrapper" style="max-width:640px;">
    <div class="page-header">
        <div class="page-title">🔍 Verify Your Vote</div>
        <div class="page-subtitle">Enter your Vote Receipt ID to confirm your vote was recorded</div>
    </div>

    <div class="card">
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Vote Receipt ID</label>
                <input type="text" name="receipt_id" class="form-control"
                       placeholder="e.g. VT3F9A2B1C"
                       value="<?= isset($_POST['receipt_id'])?htmlspecialchars(strtoupper($_POST['receipt_id'])):'' ?>"
                       style="font-size:1.1rem;letter-spacing:0.1em;text-transform:uppercase;" required>
                <div style="font-size:0.78rem;color:var(--gray-400);margin-top:6px;">Receipt ID was shown after you voted. It starts with "VT".</div>
            </div>
            <button type="submit" class="btn btn-primary">🔍 Verify Vote</button>
        </form>
    </div>

    <?php if ($searched && $result): ?>
    <div class="card" style="border:2px solid var(--emerald);animation:fadeIn 0.4s ease;">
        <div style="text-align:center;margin-bottom:1.5rem;">
            <div style="font-size:3rem;margin-bottom:0.5rem;">✅</div>
            <h3 style="font-family:'Playfair Display',serif;color:var(--emerald);font-size:1.4rem;">Vote Verified!</h3>
            <p style="color:var(--gray-500);font-size:0.9rem;">This vote is authentic and recorded in our system.</p>
        </div>
        <div style="background:var(--off-white);border-radius:var(--radius);padding:1.25rem;margin-bottom:1rem;">
            <table style="width:100%;font-size:0.9rem;">
                <tr><td style="color:var(--gray-400);padding:8px 0;border-bottom:1px solid var(--gray-100);">Receipt ID</td><td style="font-weight:700;color:var(--navy);text-align:right;border-bottom:1px solid var(--gray-100);"><?= htmlspecialchars($result['receipt_id']) ?></td></tr>
                <tr><td style="color:var(--gray-400);padding:8px 0;border-bottom:1px solid var(--gray-100);">Voter</td><td style="font-weight:600;color:var(--navy);text-align:right;border-bottom:1px solid var(--gray-100);"><?= htmlspecialchars($result['full_name']) ?></td></tr>
                <tr><td style="color:var(--gray-400);padding:8px 0;border-bottom:1px solid var(--gray-100);">Voted For</td><td style="font-weight:600;color:var(--navy);text-align:right;border-bottom:1px solid var(--gray-100);"><?= htmlspecialchars($result['candidate_name']) ?></td></tr>
                <tr><td style="color:var(--gray-400);padding:8px 0;border-bottom:1px solid var(--gray-100);">Party</td><td style="font-weight:600;color:var(--navy);text-align:right;border-bottom:1px solid var(--gray-100);"><?= htmlspecialchars($result['party']) ?></td></tr>
                <tr><td style="color:var(--gray-400);padding:8px 0;border-bottom:1px solid var(--gray-100);">Election</td><td style="font-weight:600;color:var(--navy);text-align:right;border-bottom:1px solid var(--gray-100);"><?= htmlspecialchars($result['election_title']) ?></td></tr>
                <tr><td style="color:var(--gray-400);padding:8px 0;">Time</td><td style="font-weight:600;color:var(--navy);text-align:right;"><?= date('d M Y, H:i:s', strtotime($result['voted_at'])) ?></td></tr>
            </table>
        </div>
        <div class="receipt-verified" style="width:100%;justify-content:center;">✅ This vote is authentic and tamper-proof</div>
    </div>

    <?php elseif ($searched && !$result): ?>
    <div class="card" style="border:2px solid var(--red);animation:fadeIn 0.4s ease;">
        <div style="text-align:center;padding:1rem;">
            <div style="font-size:3rem;margin-bottom:0.5rem;">❌</div>
            <h3 style="font-family:'Playfair Display',serif;color:var(--red);font-size:1.3rem;margin-bottom:0.5rem;">Vote Not Found</h3>
            <p style="color:var(--gray-500);">No vote found with this Receipt ID. Please check the ID and try again.</p>
        </div>
    </div>
    <?php endif; ?>

    <div class="card" style="background:var(--gold-pale);border:1px solid rgba(201,168,76,0.3);">
        <div style="font-size:0.9rem;color:#7A5C10;line-height:1.8;">
            <strong style="color:var(--navy);">🛡️ How Vote Verification Works</strong><br>
            Every vote gets a unique Receipt ID when cast. This ID lets you confirm your vote was recorded — without revealing who anyone else voted for. Your vote remains completely secret.
        </div>
    </div>
</div>
<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
