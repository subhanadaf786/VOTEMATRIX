<?php
require_once '../includes/db.php';
if(!isset($_SESSION['admin_id'])){header("Location: login.php");exit();}
$msg='';$msg_type='';

$elections_res=mysqli_query($conn,"SELECT * FROM elections ORDER BY id DESC");
$elections=[];while($e=mysqli_fetch_assoc($elections_res))$elections[]=$e;

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_candidate'])){
    $name=trim($_POST['name']);$party=trim($_POST['party']);$bio=trim($_POST['bio']);$election_id=intval($_POST['election_id']);
    $photo='default.png';
    if(!empty($_FILES['photo']['name'])){
        $ext=strtolower(pathinfo($_FILES['photo']['name'],PATHINFO_EXTENSION));
        if(in_array($ext,['jpg','jpeg','png','gif','webp'])){
            $filename=uniqid('cand_').'.'.$ext;
            $dest='../assets/uploads/candidates/'.$filename;
            if(move_uploaded_file($_FILES['photo']['tmp_name'],$dest)) $photo=$filename;
        }
    }
    $stmt=mysqli_prepare($conn,"INSERT INTO candidates (election_id,name,party,bio,photo) VALUES(?,?,?,?,?)");
    mysqli_stmt_bind_param($stmt,"issss",$election_id,$name,$party,$bio,$photo);
    mysqli_stmt_execute($stmt);
    mysqli_query($conn,"INSERT INTO admin_logs (admin_id,admin_name,action,details) VALUES({$_SESSION['admin_id']},'".mysqli_real_escape_string($conn,$_SESSION['admin_name'])."','ADD_CANDIDATE','Added: $name')");
    $msg="Candidate added!";$msg_type="success";
}

if(isset($_GET['delete'])){
    $did=intval($_GET['delete']);
    mysqli_query($conn,"DELETE FROM votes WHERE candidate_id=$did");
    mysqli_query($conn,"DELETE FROM candidates WHERE id=$did");
    $msg="Candidate removed.";$msg_type="success";
}

$filter_election=isset($_GET['election'])?intval($_GET['election']):($elections[0]['id']??0);
$cands=mysqli_query($conn,"SELECT * FROM candidates WHERE election_id=$filter_election ORDER BY votes DESC");
$colors=['#0A1628','#1B3A6B','#0D7A4E','#C0392B','#E67E22','#8e44ad'];
function getInitials($n){$p=explode(' ',$n);return strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):''));}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Candidates — VoteMatrix Admin</title>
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
        <li><a href="candidates.php" class="active"><span class="nav-icon">👤</span> Candidates</a></li>
        <li><a href="voters.php"><span class="nav-icon">📋</span> Voters</a></li>
        <li><a href="results.php"><span class="nav-icon">📈</span> Results</a></li>
        <li><a href="audit_log.php"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="logs.php"><span class="nav-icon">📝</span> Admin Logs</a></li>
        <li><a href="settings.php"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
</div>
<div class="sidebar-content">
    <div class="page-header"><div class="page-title">👤 Candidates</div><div class="page-subtitle">Add candidates with photos · Manage all candidates</div></div>

    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><span><?=$msg_type==='success'?'✅':'⚠️'?></span> <?=htmlspecialchars($msg)?></div><?php endif; ?>

    <!-- Add Candidate -->
    <div class="card card-gold">
        <div class="card-header">➕ Add New Candidate</div>
        <form method="POST" enctype="multipart/form-data">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="margin:0;"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" placeholder="Candidate full name" required></div>
                <div class="form-group" style="margin:0;"><label class="form-label">Party / Position *</label><input type="text" name="party" class="form-control" placeholder="Party or role" required></div>
                <div class="form-group" style="margin:0;grid-column:1/-1;"><label class="form-label">Bio / Description</label><input type="text" name="bio" class="form-control" placeholder="Short description or manifesto"></div>
                <div class="form-group" style="margin:0;"><label class="form-label">Election *</label><select name="election_id" class="form-control" required><?php foreach($elections as $e): ?><option value="<?=$e['id']?>"><?=htmlspecialchars($e['title'])?></option><?php endforeach; ?></select></div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Candidate Photo</label>
                    <div class="photo-upload-wrap" onclick="document.getElementById('candidatePhoto').click()">
                        <input type="file" name="photo" id="candidatePhoto" accept="image/*" onchange="previewPhoto(this)">
                        <img id="photoPreview" src="" style="display:none;" class="photo-preview">
                        <div id="uploadText">📸 Click to upload photo</div>
                        <div style="font-size:0.75rem;color:var(--gray-400);margin-top:4px;">JPG, PNG, WEBP · Max 2MB</div>
                    </div>
                </div>
                <div style="display:flex;align-items:flex-end;"><button type="submit" name="add_candidate" class="btn btn-gold">➕ Add Candidate</button></div>
            </div>
        </form>
    </div>

    <!-- Candidate List -->
    <div class="card">
        <div class="card-header">
            Candidate List
            <form method="GET" style="display:inline-flex;gap:8px;align-items:center;">
                <select name="election" class="form-control" onchange="this.form.submit()" style="width:auto;font-size:0.85rem;">
                    <?php foreach($elections as $e): ?><option value="<?=$e['id']?>" <?=$filter_election==$e['id']?'selected':''?>><?=htmlspecialchars($e['title'])?></option><?php endforeach; ?>
                </select>
            </form>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem;">
            <?php $ci=0; while($c=mysqli_fetch_assoc($cands)): ?>
            <div style="background:var(--off-white);border-radius:var(--radius-lg);padding:1.25rem;text-align:center;border:1px solid var(--gray-100);position:relative;">
                <?php if(!empty($c['photo'])&&$c['photo']!=='default.png'&&file_exists("../assets/uploads/candidates/".$c['photo'])): ?>
                <img src="../assets/uploads/candidates/<?=htmlspecialchars($c['photo'])?>" style="width:70px;height:70px;border-radius:50%;object-fit:cover;border:3px solid var(--gold);margin-bottom:10px;">
                <?php else: ?>
                <div style="width:70px;height:70px;border-radius:50%;background:<?=$colors[$ci%count($colors)]?>;display:flex;align-items:center;justify-content:center;font-weight:700;color:white;font-size:1.2rem;margin:0 auto 10px;"><?=getInitials($c['name'])?></div>
                <?php endif; ?>
                <div style="font-weight:700;color:var(--navy);font-size:0.95rem;margin-bottom:3px;"><?=htmlspecialchars($c['name'])?></div>
                <div style="font-size:0.78rem;color:var(--gray-400);margin-bottom:8px;"><?=htmlspecialchars($c['party'])?></div>
                <span class="badge badge-primary"><?=$c['votes']?> votes</span>
                <div style="margin-top:10px;">
                    <a href="?delete=<?=$c['id']?>&election=<?=$filter_election?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this candidate?')">Delete</a>
                </div>
            </div>
            <?php $ci++; endwhile; ?>
        </div>
    </div>
</div>
</div>

<script>
function previewPhoto(input){
    if(input.files&&input.files[0]){
        const reader=new FileReader();
        reader.onload=e=>{
            document.getElementById('photoPreview').src=e.target.result;
            document.getElementById('photoPreview').style.display='block';
            document.getElementById('uploadText').style.display='none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
