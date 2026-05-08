<?php
// VoteMatrix — Shared navbar component
// Copyright © 2025 Subhan Nadaf | J J Magdum College of Engineering | AI & DS

function renderNavbar($active = '', $isAdmin = false) {
    $prefix = $isAdmin ? '../' : '';
    $election = null;
    global $conn;
    if ($conn) {
        $election = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM elections WHERE status IN ('open','paused') ORDER BY id DESC LIMIT 1"));
    }
    $status = $election['status'] ?? 'closed';
    $badgeClass = $status === 'open' ? '' : ($status === 'paused' ? 'paused' : 'closed');
    $badgeText  = $status === 'open' ? '● Election Live' : ($status === 'paused' ? '● Paused' : '● Closed');
    ?>
    <nav class="navbar">
        <a class="navbar-brand" href="<?= $prefix ?>index.php">
            <div class="brand-icon">🗳️</div>
            <div class="brand-text">
                <div class="brand-name">VoteMatrix</div>
                <div class="brand-sub">AI &amp; DS · JJ Magdum</div>
            </div>
        </a>
        <ul class="navbar-nav">
            <?php if ($election): ?>
            <li><span class="nav-badge <?= $badgeClass ?>"><?= $badgeText ?></span></li>
            <?php endif; ?>
            <?php if (!$isAdmin): ?>
                <li><a href="<?= $prefix ?>results.php" class="nav-link <?= $active==='results'?'active':'' ?>">📊 Results</a></li>
                <li><a href="<?= $prefix ?>verify.php" class="nav-link <?= $active==='verify'?'active':'' ?>">🔍 Verify</a></li>
                <li><a href="<?= $prefix ?>predict.php" class="nav-link <?= $active==='predict'?'active':'' ?>">🔮 Predict</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php
}

function renderFooter() {
    echo '<footer class="vm-footer">
        <div>VoteMatrix · J J Magdum College of Engineering · Department of AI &amp; Data Science</div>
        <div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div>
    </footer>';
}
?>
