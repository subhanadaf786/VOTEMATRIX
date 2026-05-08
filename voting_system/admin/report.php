<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$elections_res = mysqli_query($conn,"SELECT * FROM elections ORDER BY id DESC");
$elections = [];
while($e=mysqli_fetch_assoc($elections_res))$elections[]=$e;

$selected_id = isset($_GET['election'])?intval($_GET['election']):($elections[0]['id']??0);
$election = null;
foreach($elections as $e){if($e['id']==$selected_id){$election=$e;break;}}

$report = [];
if($election){
    $cands_res = mysqli_query($conn,"SELECT * FROM candidates WHERE election_id=$selected_id AND is_nota=0 ORDER BY votes DESC");
    $report['candidates'] = [];
    $report['total_votes'] = 0;
    while($c=mysqli_fetch_assoc($cands_res)){$report['candidates'][]=$c;$report['total_votes']+=$c['votes'];}
    $nota = mysqli_fetch_assoc(mysqli_query($conn,"SELECT votes FROM candidates WHERE election_id=$selected_id AND is_nota=1 LIMIT 1"));
    $report['nota_votes'] = $nota['votes'] ?? 0;
    $report['total_voters'] = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM voters"))['c'];
    $report['voted'] = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(DISTINCT voter_id) as c FROM votes WHERE election_id=$selected_id"))['c'];
    $report['turnout'] = $report['total_voters']>0?round($report['voted']/$report['total_voters']*100,1):0;
    $first = mysqli_fetch_assoc(mysqli_query($conn,"SELECT CONVERT_TZ(MIN(voted_at),'+00:00','+05:30') as t FROM votes WHERE election_id=$selected_id"))['t'];
    $last  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT CONVERT_TZ(MAX(voted_at),'+00:00','+05:30') as t FROM votes WHERE election_id=$selected_id"))['t'];
    $peak  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT HOUR(CONVERT_TZ(voted_at,'+00:00','+05:30')) as hr,COUNT(*) as cnt FROM votes WHERE election_id=$selected_id GROUP BY hr ORDER BY cnt DESC LIMIT 1"));
    $report['first_vote'] = $first;
    $report['last_vote']  = $last;
    $report['peak_hour']  = $peak;
    $report['winner'] = $report['candidates'][0] ?? null;
    $report['runner'] = $report['candidates'][1] ?? null;
    $report['margin'] = ($report['winner']&&$report['runner'])?$report['winner']['votes']-$report['runner']['votes']:($report['winner']['votes']??0);
    $n = count($report['candidates']);
    if($n>1&&$report['total_votes']>0){
        $shares = array_map(fn($c)=>$c['votes']/$report['total_votes'],$report['candidates']);
        $even=1/$n;
        $diff=array_sum(array_map(fn($s)=>abs($s-$even),$shares));
        $report['balance_score']=round((1-$diff)*100);
        $report['balance_label']=$report['balance_score']>70?'Well Distributed':($report['balance_score']>40?'Moderate':'Dominated');
    }else{$report['balance_score']=0;$report['balance_label']='N/A';}
    $emotions_res=mysqli_query($conn,"SELECT emotion,COUNT(*) as cnt FROM votes WHERE election_id=$selected_id AND emotion IS NOT NULL GROUP BY emotion");
    $report['emotions']=[];
    while($em=mysqli_fetch_assoc($emotions_res))$report['emotions'][$em['emotion']]=$em['cnt'];
}
$colors=['#533afd','#1c1e54','#15be53','#ea2261','#f96bee','#9b6829'];
function getInitials($n){$p=explode(' ',$n);return strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):''));}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Election Report — VoteMatrix</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<style>
@media print{.navbar,.sidebar,.no-print{display:none!important;}.admin-layout{display:block;}.sidebar-content{padding:0;}}
.winner-card{border:2px solid var(--purple);background:linear-gradient(135deg,var(--brand-dark),var(--dark-navy));border-radius:var(--r-nav);padding:1.75rem;color:white;position:relative;overflow:hidden;margin-bottom:1.5rem;}
.winner-card::after{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--purple),var(--magenta));}
.report-box{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-nav);padding:1.5rem;margin-bottom:1.25rem;}
.report-box h4{font-family:var(--font-heading);font-size:0.95rem;font-weight:700;color:var(--deep-navy);margin-bottom:1rem;padding-bottom:0.75rem;border-bottom:1px solid var(--border);}
.tl-item{display:flex;gap:12px;align-items:flex-start;padding:8px 0;border-bottom:1px solid var(--border);}
.tl-dot{width:10px;height:10px;border-radius:50%;background:var(--purple);margin-top:5px;flex-shrink:0;}
</style>
</head>
<body>
<nav class="navbar no-print">
    <a class="navbar-brand" href="dashboard.php"><div class="brand-icon">🗳️</div><div class="brand-text"><div class="brand-name">VoteMatrix</div><div class="brand-sub">AI &amp; DS · JJ Magdum</div></div></a>
    <ul class="navbar-nav"><li><a href="../results.php" class="nav-link" target="_blank">🌐 Public</a></li><li><a href="logout.php" class="nav-link">Logout</a></li></ul>
</nav>
<div class="admin-layout">
<div class="sidebar no-print">
    <ul class="sidebar-nav">
        <li><a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a></li>
        <li><a href="elections.php"><span class="nav-icon">🗳️</span> Elections</a></li>
        <li><a href="candidates.php"><span class="nav-icon">👤</span> Candidates</a></li>
        <li><a href="voters.php"><span class="nav-icon">📋</span> Voters</a></li>
        <li><a href="results.php"><span class="nav-icon">📈</span> Results</a></li>
        <li><a href="report.php" class="active"><span class="nav-icon">🧾</span> Report</a></li>
        <li><a href="simulation.php"><span class="nav-icon">🎮</span> Simulation</a></li>
        <li><a href="audit_log.php"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="settings.php"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
</div>
<div class="sidebar-content">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:1.5rem;">
        <div><span class="section-label">Auto-Generated</span><div class="page-title">🧾 Election Summary Report</div><div class="page-subtitle">Generated: <?=date('d M Y, h:i A')?> IST</div></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;" class="no-print">
            <form method="GET" style="display:inline-flex;gap:8px;align-items:center;">
                <select name="election" class="form-control" onchange="this.form.submit()" style="width:auto;">
                    <?php foreach($elections as $ae): ?><option value="<?=$ae['id']?>" <?=$selected_id==$ae['id']?'selected':''?>><?=htmlspecialchars($ae['title'])?></option><?php endforeach; ?>
                </select>
            </form>
            <button onclick="window.print()" class="btn btn-ghost btn-sm">🖨️ Print</button>
            <a href="export_csv.php?election=<?=$selected_id?>" class="btn btn-info btn-sm">⬇️ CSV</a>
        </div>
    </div>

    <?php if(empty($report['candidates'])): ?>
    <div class="card" style="text-align:center;padding:3rem;"><div style="font-size:3rem;margin-bottom:1rem;">📄</div><p style="color:var(--slate);">No data available yet.</p></div>
    <?php else: ?>

    <!-- Winner Highlight -->
    <?php if($report['winner']&&$report['total_votes']>0):$w=$report['winner'];$wpct=round($w['votes']/$report['total_votes']*100,1);?>
    <div class="winner-card">
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
            <div style="font-size:3rem;">🏆</div>
            <div style="flex:1;">
                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.14em;color:var(--purple-light);font-weight:700;margin-bottom:5px;">Election Winner</div>
                <div style="font-family:var(--font-heading);font-size:1.6rem;font-weight:800;color:white;margin-bottom:3px;"><?=htmlspecialchars($w['name'])?></div>
                <div style="font-size:0.85rem;color:var(--purple-light);"><?=htmlspecialchars($w['party'])?></div>
                <?php if($report['runner']): ?>
                <div style="margin-top:8px;font-size:0.82rem;color:rgba(255,255,255,0.7);">Margin of Victory: <strong style="color:white;"><?=$report['margin']?> votes</strong> over <?=htmlspecialchars($report['runner']['name'])?></div>
                <?php endif; ?>
            </div>
            <div style="text-align:center;"><div style="font-family:var(--font-heading);font-size:2.75rem;font-weight:800;color:var(--purple-light);"><?=$wpct?>%</div><div style="font-size:0.7rem;color:var(--slate);text-transform:uppercase;"><?=$w['votes']?> votes</div></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
        <div class="stat-card"><div class="stat-icon">🗳️</div><div class="stat-label">Total Votes</div><div class="stat-value"><?=number_format($report['total_votes'])?></div></div>
        <div class="stat-card success"><div class="stat-icon">✅</div><div class="stat-label">Participated</div><div class="stat-value"><?=number_format($report['voted'])?></div></div>
        <div class="stat-card"><div class="stat-icon">👥</div><div class="stat-label">Registered</div><div class="stat-value"><?=number_format($report['total_voters'])?></div></div>
        <div class="stat-card warning"><div class="stat-icon">📈</div><div class="stat-label">Turnout</div><div class="stat-value"><?=$report['turnout']?>%</div></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
        <!-- Rankings -->
        <div class="report-box">
            <h4>📊 Final Rankings</h4>
            <?php $rank_icons=['🥇','🥈','🥉','4️⃣','5️⃣','6️⃣'];
            foreach($report['candidates'] as $ri=>$c):
                $cpct=$report['total_votes']>0?round($c['votes']/$report['total_votes']*100,1):0;
            ?>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;<?=$ri===0?'padding:10px;background:var(--info-pale);border-radius:var(--r-card);border:1.5px solid var(--border-soft);':''?>">
                <div style="font-size:1.3rem;flex-shrink:0;"><?=$rank_icons[$ri]??($ri+1).'.'?></div>
                <?php if(!empty($c['photo'])&&$c['photo']!=='default.png'&&file_exists("../assets/uploads/candidates/".$c['photo'])): ?>
                <img src="../assets/uploads/candidates/<?=htmlspecialchars($c['photo'])?>" style="width:34px;height:34px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                <?php else: ?>
                <div style="width:34px;height:34px;border-radius:50%;background:<?=$colors[$ri%count($colors)]?>;display:flex;align-items:center;justify-content:center;font-weight:700;color:white;font-size:0.68rem;flex-shrink:0;"><?=getInitials($c['name'])?></div>
                <?php endif; ?>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;font-size:0.85rem;color:var(--deep-navy);"><?=htmlspecialchars($c['name'])?> <?php if($ri===0): ?><span class="badge badge-primary" style="font-size:0.58rem;">🏆 Winner</span><?php endif; ?></div>
                    <div style="height:5px;background:var(--border);border-radius:10px;margin-top:4px;overflow:hidden;"><div style="height:5px;width:<?=$cpct?>%;background:<?=$colors[$ri%count($colors)]?>;border-radius:10px;"></div></div>
                </div>
                <div style="text-align:right;flex-shrink:0;"><div style="font-weight:700;font-size:0.88rem;color:var(--deep-navy);"><?=$c['votes']?></div><div style="font-size:0.7rem;color:var(--slate);"><?=$cpct?>%</div></div>
            </div>
            <?php endforeach; ?>
            <?php if($report['nota_votes']>0): ?><div style="font-size:0.8rem;color:var(--slate);padding-top:8px;border-top:1px solid var(--border);">🚫 NOTA: <?=$report['nota_votes']?> votes</div><?php endif; ?>
        </div>

        <div>
            <!-- Timeline -->
            <div class="report-box" style="margin-bottom:1.25rem;">
                <h4>📅 Election Timeline</h4>
                <?php if($report['first_vote']): ?>
                <div class="tl-item"><div class="tl-dot"></div><div><div style="font-size:0.82rem;font-weight:600;color:var(--deep-navy);">First Vote</div><div style="font-size:0.75rem;color:var(--slate);"><?=date('d M Y, h:i:s A',strtotime($report['first_vote']))?> IST</div></div></div>
                <?php if($report['peak_hour']): ?>
                <div class="tl-item"><div class="tl-dot" style="background:var(--magenta);"></div><div><div style="font-size:0.82rem;font-weight:600;color:var(--deep-navy);">⚡ Peak Hour</div><div style="font-size:0.75rem;color:var(--slate);"><?=date('g:00 A',mktime($report['peak_hour']['hr'],0,0))?> IST · <?=$report['peak_hour']['cnt']?> votes</div></div></div>
                <?php endif; ?>
                <div class="tl-item" style="border:none;"><div class="tl-dot" style="background:var(--success);"></div><div><div style="font-size:0.82rem;font-weight:600;color:var(--deep-navy);">Last Vote</div><div style="font-size:0.75rem;color:var(--slate);"><?=date('d M Y, h:i:s A',strtotime($report['last_vote']))?> IST</div></div></div>
                <?php else: ?><div style="font-size:0.875rem;color:var(--slate);">No votes yet.</div><?php endif; ?>
            </div>

            <!-- Distribution Balance -->
            <div class="report-box" style="margin-bottom:1.25rem;">
                <h4>📊 Vote Distribution</h4>
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                    <div style="flex:1;height:10px;background:var(--border);border-radius:20px;overflow:hidden;"><div style="height:10px;width:<?=$report['balance_score']?>%;background:<?=$report['balance_score']>70?'var(--success)':($report['balance_score']>40?'var(--warning)':'var(--ruby)')?>;border-radius:20px;"></div></div>
                    <div style="font-weight:700;font-size:0.95rem;color:var(--deep-navy);"><?=$report['balance_score']?>%</div>
                </div>
                <span class="badge badge-<?=$report['balance_score']>70?'success':($report['balance_score']>40?'warning':'danger')?>"><?=$report['balance_label']?></span>
                <div style="font-size:0.78rem;color:var(--slate);margin-top:6px;"><?=$report['balance_score']>70?'Votes spread fairly across all candidates.':($report['balance_score']>40?'Some candidates have higher vote share.':'One candidate is heavily dominating.')?></div>
            </div>

            <!-- Emotion Sentiment -->
            <?php if(!empty($report['emotions'])): ?>
            <div class="report-box">
                <h4>😊 Voter Sentiment</h4>
                <?php $total_em=array_sum($report['emotions']);$em_map=['happy'=>['😊','Satisfied','var(--success)'],'neutral'=>['😐','Neutral','var(--warning)'],'sad'=>['😞','Dissatisfied','var(--ruby)']];
                foreach($em_map as $key=>$em):$cnt=$report['emotions'][$key]??0;$pct=$total_em>0?round($cnt/$total_em*100):0;?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <div style="font-size:1.2rem;"><?=$em[0]?></div>
                    <div style="flex:1;"><div style="display:flex;justify-content:space-between;margin-bottom:3px;"><span style="font-size:0.78rem;font-weight:500;color:var(--dark-slate);"><?=$em[1]?></span><span style="font-size:0.75rem;color:var(--slate);"><?=$cnt?> (<?=$pct?>%)</span></div><div style="height:8px;background:var(--border);border-radius:20px;overflow:hidden;"><div style="height:8px;width:<?=$pct?>%;background:<?=$em[2]?>;border-radius:20px;"></div></div></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pie Chart -->
    <div class="report-box"><h4>🥧 Vote Share</h4><canvas id="repPie" style="max-height:260px;"></canvas></div>

    <div style="border-top:1px solid var(--border);padding-top:1rem;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:0.72rem;color:var(--slate);">
        <div>VoteMatrix · J J Magdum College of Engineering · AI & DS Department</div>
        <div>© 2025 Subhan Nadaf · <?=date('d M Y, h:i A')?> IST</div>
    </div>

    <?php endif; ?>
</div>
</div>

<script>
<?php if(!empty($report['candidates'])&&$report['total_votes']>0): ?>
new Chart(document.getElementById('repPie'),{type:'doughnut',data:{labels:<?=json_encode(array_column($report['candidates'],'name'))?>,datasets:[{data:<?=json_encode(array_column($report['candidates'],'votes'))?>,backgroundColor:<?=json_encode(array_slice($colors,0,count($report['candidates'])))?>,borderWidth:3,borderColor:'#fff',hoverOffset:8}]},options:{responsive:true,plugins:{legend:{position:'right',labels:{font:{size:12},padding:16}}}}});
<?php endif; ?>
window.addEventListener('beforeprint',()=>{});
</script>
</body>
</html>
