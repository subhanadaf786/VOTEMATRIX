<?php
require_once '../includes/db.php';
if(!isset($_SESSION['admin_id'])){header("Location: login.php");exit();}
$msg='';$msg_type='';

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['add_voter'])){
    $vid=strtoupper(trim($_POST['voter_id']));$name=trim($_POST['full_name']);
    $email=trim($_POST['email']);$phone=trim($_POST['phone']);
    $pass=password_hash(trim($_POST['password']),PASSWORD_DEFAULT);
    $photo='default.png';
    if(!empty($_FILES['photo']['name'])){
        $ext=strtolower(pathinfo($_FILES['photo']['name'],PATHINFO_EXTENSION));
        if(in_array($ext,['jpg','jpeg','png','gif','webp'])){
            $filename=uniqid('voter_').'.'.$ext;
            if(move_uploaded_file($_FILES['photo']['tmp_name'],'../assets/uploads/voters/'.$filename))$photo=$filename;
        }
    }
    $check=mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM voters WHERE voter_id='".mysqli_real_escape_string($conn,$vid)."'"));
    if($check){$msg="Voter ID already exists.";$msg_type="danger";}
    else{
        $stmt=mysqli_prepare($conn,"INSERT INTO voters (voter_id,full_name,email,phone,password,photo) VALUES(?,?,?,?,?,?)");
        mysqli_stmt_bind_param($stmt,"ssssss",$vid,$name,$email,$phone,$pass,$photo);
        mysqli_stmt_execute($stmt);
        mysqli_query($conn,"INSERT INTO admin_logs (admin_id,admin_name,action,details) VALUES({$_SESSION['admin_id']},'".mysqli_real_escape_string($conn,$_SESSION['admin_name'])."','ADD_VOTER','Added voter: $name ($vid)')");
        $msg="Voter registered!";$msg_type="success";
    }
}

if(isset($_GET['delete'])){mysqli_query($conn,"DELETE FROM voters WHERE id=".intval($_GET['delete']));$msg="Voter removed.";$msg_type="success";}
if(isset($_GET['reset'])){$rid=intval($_GET['reset']);mysqli_query($conn,"UPDATE voters SET has_voted=0,voted_for=NULL,voted_at=NULL WHERE id=$rid");$msg="Voter reset.";$msg_type="success";}

$search=isset($_GET['search'])?mysqli_real_escape_string($conn,$_GET['search']):'';
$where=$search?"WHERE voter_id LIKE '%$search%' OR full_name LIKE '%$search%' OR phone LIKE '%$search%'":'';
$voters=mysqli_query($conn,"SELECT * FROM voters $where ORDER BY id DESC");
$total=mysqli_num_rows($voters);
$voted_count=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters WHERE has_voted=1"))['c'];
$not_voted=$total-$voted_count;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Voters — VoteMatrix Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php"><div class="brand-icon">⚙️</div><div class="brand-text"><div class="brand-name">VoteMatrix</div><div class="brand-sub">AI &amp; DS · JJ Magdum</div></div></a>
    <ul class="navbar-nav"><li><a href="logout.php" class="nav-link">Logout</a></li></ul>
</nav>
<div class="admin-layout">
<div class="sidebar">
    <ul class="sidebar-nav">
        <li><a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a></li>
        <li><a href="elections.php"><span class="nav-icon">🗳️</span> Elections</a></li>
        <li><a href="candidates.php"><span class="nav-icon">👤</span> Candidates</a></li>
        <li><a href="voters.php" class="active"><span class="nav-icon">📋</span> Voters</a></li>
        <li><a href="results.php"><span class="nav-icon">📈</span> Results</a></li>
        <li><a href="audit_log.php"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="logs.php"><span class="nav-icon">📝</span> Admin Logs</a></li>
        <li><a href="settings.php"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
</div>
<div class="sidebar-content">
    <div class="page-header"><div class="page-title">📋 Voters</div><div class="page-subtitle"><?=$total?> registered voters · <?=$voted_count?> voted · <?=$not_voted?> pending</div></div>

    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><span><?=$msg_type==='success'?'✅':'⚠️'?></span> <?=htmlspecialchars($msg)?></div><?php endif; ?>

    <!-- Voter Status Summary -->
    <div class="voter-status-grid">
        <div class="voter-status-card voted"><div class="voter-status-num"><?=$voted_count?></div><div class="voter-status-label">✅ Voted</div></div>
        <div class="voter-status-card not-voted"><div class="voter-status-num"><?=$not_voted?></div><div class="voter-status-label">⏳ Not Yet Voted</div></div>
    </div>

    <!-- Add Voter -->
    <div class="card card-gold">
        <div class="card-header">➕ Register New Voter</div>
        <form method="POST" enctype="multipart/form-data">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="margin:0;"><label class="form-label">Voter ID *</label><input type="text" name="voter_id" class="form-control" placeholder="e.g. V006" required></div>
                <div class="form-group" style="margin:0;"><label class="form-label">Full Name *</label><input type="text" name="full_name" class="form-control" placeholder="Full name" required></div>
                <div class="form-group" style="margin:0;"><label class="form-label">Email</label><input type="email" name="email" class="form-control" placeholder="email@example.com"></div>
                <div class="form-group" style="margin:0;"><label class="form-label">Phone Number</label><input type="text" name="phone" class="form-control" placeholder="+91 98765 43210"></div>
                <div class="form-group" style="margin:0;"><label class="form-label">Password *</label><input type="text" name="password" class="form-control" placeholder="Set login password" required></div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Voter Photo (ID Verification)</label>
                    <div class="photo-upload-wrap" onclick="document.getElementById('voterPhoto').click()">
                        <input type="file" name="photo" id="voterPhoto" accept="image/*" onchange="previewVoterPhoto(this)">
                        <img id="voterPhotoPreview" src="" style="display:none;" class="photo-preview">
                        <div id="voterUploadText">📸 Click to upload photo</div>
                    </div>
                </div>
                <div style="grid-column:1/-1;"><button type="submit" name="add_voter" class="btn btn-gold">➕ Register Voter</button></div>
            </div>
        </form>
    </div>

    <!-- Search + Table -->
    <div class="card">
        <div class="card-header">
            Voter Registry
            <form method="GET" style="display:flex;gap:8px;">
                <input type="text" name="search" class="form-control" placeholder="Search by name, ID or phone..." value="<?=htmlspecialchars($search)?>" style="width:240px;font-size:0.85rem;">
                <button type="submit" class="btn btn-outline btn-sm">Search</button>
                <?php if($search): ?><a href="voters.php" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
            </form>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>Photo</th><th>Voter ID</th><th>Name</th><th>Phone</th><th>Status</th><th>Voted At</th><th>Actions</th></tr></thead>
                <tbody>
                <?php $n=1; while($v=mysqli_fetch_assoc($voters)): ?>
                <tr>
                    <td><?=$n++?></td>
                    <td>
                        <?php if(!empty($v['photo'])&&$v['photo']!=='default.png'&&file_exists("../assets/uploads/voters/".$v['photo'])): ?>
                        <img src="../assets/uploads/voters/<?=htmlspecialchars($v['photo'])?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid var(--gold);">
                        <?php else: ?>
                        <div style="width:36px;height:36px;border-radius:50%;background:var(--navy-light);display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:700;color:white;"><?=strtoupper(substr($v['full_name'],0,1))?></div>
                        <?php endif; ?>
                    </td>
                    <td><code style="background:var(--gray-50);padding:2px 8px;border-radius:6px;font-size:0.82rem;color:var(--navy);"><?=htmlspecialchars($v['voter_id'])?></code></td>
                    <td style="font-weight:500;color:var(--navy);"><?=htmlspecialchars($v['full_name'])?></td>
                    <td style="font-size:0.85rem;color:var(--gray-500);"><?=$v['phone']?htmlspecialchars($v['phone']):'—'?></td>
                    <td><span class="badge badge-<?=$v['has_voted']?'success':'warning'?>"><?=$v['has_voted']?'✅ Voted':'⏳ Pending'?></span></td>
                    <td style="font-size:0.8rem;color:var(--gray-400);"><?=$v['voted_at']?date('d M Y, H:i',strtotime($v['voted_at'])):'—'?></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <?php if($v['has_voted']): ?><a href="?reset=<?=$v['id']?>" class="btn btn-outline btn-sm" onclick="return confirm('Reset this voter?')">↩ Reset</a><?php endif; ?>
                            <a href="?delete=<?=$v['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete voter?')">Delete</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
<script>
function previewVoterPhoto(input){
    if(input.files&&input.files[0]){
        const reader=new FileReader();
        reader.onload=e=>{
            document.getElementById('voterPhotoPreview').src=e.target.result;
            document.getElementById('voterPhotoPreview').style.display='block';
            document.getElementById('voterUploadText').style.display='none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
