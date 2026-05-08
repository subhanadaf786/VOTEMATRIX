<?php
require_once 'includes/db.php';
if (!isset($_SESSION['voter_id'])) { header("Location: index.php"); exit(); }

$voter_id = $_SESSION['voter_id'];
$voter = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM voters WHERE id=$voter_id"));
$msg = ''; $msg_type = '';

// Handle photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $phone    = trim($_POST['phone']);
    $email    = trim($_POST['email']);
    $photo    = $voter['photo'] ?? 'default.png';

    // Handle photo upload
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $filename = 'voter_' . $voter_id . '_' . uniqid() . '.' . $ext;
            $dest = 'assets/uploads/voters/' . $filename;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                // Delete old photo
                if ($voter['photo'] && $voter['photo'] !== 'default.png' && file_exists('assets/uploads/voters/'.$voter['photo'])) {
                    unlink('assets/uploads/voters/'.$voter['photo']);
                }
                $photo = $filename;
            }
        }
    }

    // Update profile
    $stmt = mysqli_prepare($conn, "UPDATE voters SET phone=?, email=?, photo=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "sssi", $phone, $email, $photo, $voter_id);
    mysqli_stmt_execute($stmt);

    $msg = "Profile updated successfully!"; $msg_type = "success";
    $voter = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM voters WHERE id=$voter_id"));
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if (!password_verify($current, $voter['password'])) {
        $msg = "Current password is incorrect."; $msg_type = "danger";
    } elseif (strlen($new) < 6) {
        $msg = "New password must be at least 6 characters."; $msg_type = "danger";
    } elseif ($new !== $confirm) {
        $msg = "Passwords do not match."; $msg_type = "danger";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE voters SET password='$hashed' WHERE id=$voter_id");
        $msg = "Password changed successfully!"; $msg_type = "success";
    }
}

// Get vote history
$votes_res = mysqli_query($conn,
    "SELECT v.receipt_id, CONVERT_TZ(v.voted_at,'+00:00','+05:30') as voted_at_ist,
            c.name as candidate_name, e.title as election_title
     FROM votes v
     JOIN candidates c ON v.candidate_id = c.id
     JOIN elections e ON v.election_id = e.id
     WHERE v.voter_id = $voter_id
     ORDER BY v.voted_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Profile — VoteMatrix</title>
<link rel="stylesheet" href="assets/css/style.css">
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
        <li><a href="vote.php" class="nav-link">🗳️ Vote</a></li>
        <li><a href="results.php" class="nav-link">📊 Results</a></li>
        <li><a href="verify.php" class="nav-link">🔍 Verify</a></li>
        <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul>
</nav>

<div class="page-wrapper" style="max-width:820px;">
    <div class="page-header">
        <span class="section-label">Voter Account</span>
        <div class="page-title">👤 My Profile</div>
        <div class="page-subtitle">Update your information, photo, and password</div>
    </div>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>"><span><?= $msg_type==='success'?'✅':'⚠️' ?></span> <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">

        <!-- Profile Info Card -->
        <div class="card">
            <div class="card-header">📝 Update Profile</div>
            <form method="POST" enctype="multipart/form-data">

                <!-- Photo Upload -->
                <div class="form-group" style="text-align:center;">
                    <label class="form-label" style="text-align:left; display:block;">Profile Photo</label>
                    <div class="photo-upload-wrap" onclick="document.getElementById('profilePhoto').click()">
                        <input type="file" name="photo" id="profilePhoto" accept="image/*" onchange="previewPhoto(this)">
                        <?php if (!empty($voter['photo']) && $voter['photo'] !== 'default.png' && file_exists("assets/uploads/voters/".$voter['photo'])): ?>
                        <img id="photoPreview" src="assets/uploads/voters/<?= htmlspecialchars($voter['photo']) ?>" class="photo-preview">
                        <?php else: ?>
                        <img id="photoPreview" src="" style="display:none;" class="photo-preview">
                        <div id="uploadText" style="font-size:2rem; margin-bottom:8px;">👤</div>
                        <?php endif; ?>
                        <div style="font-size:0.78rem; color:var(--slate); margin-top:4px;">Click to upload photo · JPG, PNG · Max 2MB</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($voter['full_name']) ?>" disabled style="background:var(--page-bg); cursor:not-allowed;">
                    <div class="form-hint">Name cannot be changed. Contact admin.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Voter ID</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($voter['voter_id']) ?>" disabled style="background:var(--page-bg); cursor:not-allowed;">
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="your@email.com"
                           value="<?= htmlspecialchars($voter['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210"
                           value="<?= htmlspecialchars($voter['phone'] ?? '') ?>">
                </div>

                <button type="submit" name="update_profile" class="btn btn-primary btn-block">
                    💾 Save Profile
                </button>
            </form>
        </div>

        <!-- Right Column -->
        <div>
            <!-- Change Password -->
            <div class="card">
                <div class="card-header">🔒 Change Password</div>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-ghost btn-block">
                        🔑 Change Password
                    </button>
                </form>
            </div>

            <!-- Account Info -->
            <div class="card card-purple">
                <div class="card-header">ℹ️ Account Details</div>
                <div style="font-size:0.85rem; line-height:2.2;">
                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--border-soft); padding-bottom:6px; margin-bottom:6px;">
                        <span style="color:var(--slate);">Voter ID</span>
                        <code><?= htmlspecialchars($voter['voter_id']) ?></code>
                    </div>
                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--border-soft); padding-bottom:6px; margin-bottom:6px;">
                        <span style="color:var(--slate);">Status</span>
                        <span class="badge badge-<?= $voter['has_voted']?'success':'warning' ?>"><?= $voter['has_voted']?'Voted':'Not Voted' ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--border-soft); padding-bottom:6px; margin-bottom:6px;">
                        <span style="color:var(--slate);">Registered</span>
                        <span style="color:var(--deep-navy); font-weight:500;"><?= date('d M Y', strtotime($voter['created_at'])) ?></span>
                    </div>
                    <?php if ($voter['voted_at']): ?>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--slate);">Voted At</span>
                        <span style="color:var(--deep-navy); font-weight:500;"><?= date('d M Y, H:i', strtotime($voter['voted_at'])) ?> IST</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Vote History -->
    <div class="card">
        <div class="card-header">🗳️ My Vote History</div>
        <?php
        $vote_count = 0;
        $rows = '';
        while ($v = mysqli_fetch_assoc($votes_res)) {
            $vote_count++;
            $rows .= "<tr>
                <td><code>{$v['receipt_id']}</code></td>
                <td style='font-weight:500; color:var(--deep-navy);'>".htmlspecialchars($v['election_title'])."</td>
                <td style='font-weight:600; color:var(--purple);'>".htmlspecialchars($v['candidate_name'])."</td>
                <td style='font-size:0.82rem; color:var(--slate);'>".($v['voted_at_ist'] ? date('d M Y, H:i', strtotime($v['voted_at_ist'])).' IST' : '—')."</td>
                <td><a href='verify.php?receipt=".htmlspecialchars($v['receipt_id'])."' style='color:var(--purple); font-size:0.8rem; font-weight:600; text-decoration:none;'>Verify →</a></td>
            </tr>";
        }
        ?>
        <?php if ($vote_count === 0): ?>
        <div style="text-align:center; padding:2rem; color:var(--slate);">You have not voted in any election yet.</div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Receipt ID</th><th>Election</th><th>Voted For</th><th>Time (IST)</th><th>Action</th></tr></thead>
                <tbody><?= $rows ?></tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div style="text-align:center; font-size:0.72rem; color:var(--slate);">
        © 2025 VoteMatrix · Developed by Subhan Nadaf · J J Magdum College of Engineering
    </div>
</div>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            const prev = document.getElementById('photoPreview');
            prev.src = e.target.result;
            prev.style.display = 'block';
            const ut = document.getElementById('uploadText');
            if (ut) ut.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>
</html>
