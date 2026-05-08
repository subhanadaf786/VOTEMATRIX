<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

// Filters
$filter_election = isset($_GET['election']) ? intval($_GET['election']) : 0;
$filter_date     = isset($_GET['date']) ? $_GET['date'] : '';
$filter_hour     = isset($_GET['hour']) ? intval($_GET['hour']) : -1;
$page            = max(1, intval($_GET['page'] ?? 1));
$per_page        = 25;
$offset          = ($page - 1) * $per_page;

// Get all elections for dropdown
$elections_res = mysqli_query($conn, "SELECT * FROM elections ORDER BY id DESC");
$elections = [];
while ($e = mysqli_fetch_assoc($elections_res)) $elections[] = $e;
if (!$filter_election && !empty($elections)) $filter_election = $elections[0]['id'];

// Build WHERE — use CONVERT_TZ for IST
$where = "WHERE v.election_id = $filter_election";
if ($filter_date) {
    // Filter by IST date
    $where .= " AND DATE(CONVERT_TZ(v.voted_at,'+00:00','+05:30')) = '".mysqli_real_escape_string($conn,$filter_date)."'";
}
if ($filter_hour >= 0) {
    $where .= " AND HOUR(CONVERT_TZ(v.voted_at,'+00:00','+05:30')) = $filter_hour";
}

// Total count
$total_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM votes v $where"))['c'];
$total_pages = ceil($total_count / $per_page);

// Fetch votes — show IST time
$sql = "SELECT
            v.id,
            v.receipt_id,
            CONVERT_TZ(v.voted_at,'+00:00','+05:30') as voted_at_ist,
            vr.voter_id as voter_uid,
            vr.full_name as voter_name,
            vr.phone,
            c.name as candidate_name,
            c.party,
            e.title as election_title
        FROM votes v
        JOIN voters vr ON v.voter_id = vr.id
        JOIN candidates c ON v.candidate_id = c.id
        JOIN elections e ON v.election_id = e.id
        $where
        ORDER BY v.voted_at DESC
        LIMIT $per_page OFFSET $offset";
$votes_res = mysqli_query($conn, $sql);

// Hourly breakdown in IST
$hourly = mysqli_query($conn,
    "SELECT HOUR(CONVERT_TZ(voted_at,'+00:00','+05:30')) as hr, COUNT(*) as cnt
     FROM votes v $where
     GROUP BY hr ORDER BY hr");
$hourly_data = [];
while ($h = mysqli_fetch_assoc($hourly)) $hourly_data[$h['hr']] = $h['cnt'];

// Summary stats
$first_vote = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT CONVERT_TZ(MIN(voted_at),'+00:00','+05:30') as ft FROM votes v $where"))['ft'];
$last_vote  = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT CONVERT_TZ(MAX(voted_at),'+00:00','+05:30') as lt FROM votes v $where"))['lt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Audit Log — VoteMatrix Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php">
        <div class="brand-icon">⚙️</div>
        <div class="brand-text">
            <div class="brand-name">VoteMatrix</div>
            <div class="brand-sub">AI &amp; DS · JJ Magdum</div>
        </div>
    </a>
    <ul class="navbar-nav">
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
        <li><a href="audit_log.php" class="active"><span class="nav-icon">🔍</span> Audit Log</a></li>
        <li><a href="logs.php"><span class="nav-icon">📝</span> Admin Logs</a></li>
        <li><a href="settings.php"><span class="nav-icon">⚙️</span> Settings</a></li>
    </ul>
</div>

<div class="sidebar-content">
    <div class="page-header">
        <div class="page-title">🔍 Audit Log</div>
        <div class="page-subtitle">All times shown in <strong>IST (India Standard Time)</strong> · Tamper-proof vote trail</div>
    </div>

    <!-- Filters -->
    <div class="card" style="padding:1.25rem;">
        <form method="GET" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
            <div>
                <label class="form-label">Election</label>
                <select name="election" class="form-control" style="width:auto;">
                    <?php foreach ($elections as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $filter_election==$e['id']?'selected':'' ?>><?= htmlspecialchars($e['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label">Filter by Date (IST)</label>
                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($filter_date) ?>">
            </div>
            <div>
                <label class="form-label">Filter by Hour (IST)</label>
                <select name="hour" class="form-control" style="width:auto;">
                    <option value="-1">All Hours</option>
                    <?php for ($h = 0; $h < 24; $h++): ?>
                    <option value="<?= $h ?>" <?= $filter_hour==$h?'selected':'' ?>>
                        <?= date('g:00 A', mktime($h, 0, 0)) ?> IST
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
                <a href="audit_log.php" class="btn btn-outline btn-sm">Clear</a>
                <a href="export_csv.php?election=<?= $filter_election ?>&date=<?= urlencode($filter_date) ?>&hour=<?= $filter_hour ?>" class="btn btn-outline btn-sm">⬇️ Export CSV</a>
            </div>
        </form>
    </div>

    <!-- Summary Stats -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr); margin-bottom:1.5rem;">
        <div class="stat-card gold">
            <div class="stat-label">Total Votes</div>
            <div class="stat-value"><?= number_format($total_count) ?></div>
        </div>
        <div class="stat-card emerald">
            <div class="stat-label">First Vote (IST)</div>
            <div style="font-size:0.9rem; font-weight:600; color:var(--navy); margin-top:8px;">
                <?= $first_vote ? date('d M, H:i', strtotime($first_vote)) : '—' ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Last Vote (IST)</div>
            <div style="font-size:0.9rem; font-weight:600; color:var(--navy); margin-top:8px;">
                <?= $last_vote ? date('d M, H:i', strtotime($last_vote)) : '—' ?>
            </div>
        </div>
        <div class="stat-card orange">
            <div class="stat-label">Peak Hour (IST)</div>
            <div style="font-size:0.9rem; font-weight:600; color:var(--navy); margin-top:8px;">
                <?php if (!empty($hourly_data)):
                    $peak_hr = array_search(max($hourly_data), $hourly_data);
                    echo date('g:00 A', mktime($peak_hr, 0, 0));
                else: echo '—'; endif; ?>
            </div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 260px; gap:1.5rem; align-items:start;">

        <!-- Vote Log Table -->
        <div class="card">
            <div class="card-header">
                Vote Records
                <span style="font-size:0.8rem; font-weight:400; color:var(--gray-400);"><?= number_format($total_count) ?> total · All times IST</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Receipt ID</th>
                            <th>Voter ID</th>
                            <th>Voter Name</th>
                            <th>Voted For</th>
                            <th>Party</th>
                            <th>Date (IST)</th>
                            <th>Time (IST)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($votes_res) === 0): ?>
                        <tr><td colspan="8" style="text-align:center; padding:2rem; color:var(--gray-400);">No votes found.</td></tr>
                        <?php else: ?>
                        <?php $n = $offset + 1; while ($v = mysqli_fetch_assoc($votes_res)): ?>
                        <tr>
                            <td style="color:var(--gray-400);"><?= $n++ ?></td>
                            <td>
                                <code style="font-size:0.78rem; background:var(--gold-pale); color:#8B6914; padding:2px 7px; border-radius:5px; font-weight:600;">
                                    <?= htmlspecialchars($v['receipt_id'] ?? 'N/A') ?>
                                </code>
                            </td>
                            <td>
                                <code style="font-size:0.8rem; background:var(--gray-50); padding:2px 7px; border-radius:5px;">
                                    <?= htmlspecialchars($v['voter_uid']) ?>
                                </code>
                            </td>
                            <td style="font-weight:500; color:var(--navy);"><?= htmlspecialchars($v['voter_name']) ?></td>
                            <td style="font-weight:600; color:var(--navy);"><?= htmlspecialchars($v['candidate_name']) ?></td>
                            <td style="font-size:0.82rem; color:var(--gray-500);"><?= htmlspecialchars($v['party']) ?></td>
                            <td style="font-size:0.82rem; color:var(--gray-700); white-space:nowrap;">
                                <?= $v['voted_at_ist'] ? date('d M Y', strtotime($v['voted_at_ist'])) : '—' ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <span style="background:var(--navy); color:var(--gold); padding:3px 10px; border-radius:20px; font-size:0.78rem; font-weight:600;">
                                    <?= $v['voted_at_ist'] ? date('h:i:s A', strtotime($v['voted_at_ist'])) : '—' ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div style="display:flex; justify-content:center; gap:6px; margin-top:1rem; padding-top:1rem; border-top:1px solid var(--gray-100); flex-wrap:wrap;">
                <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                <a href="?election=<?= $filter_election ?>&date=<?= urlencode($filter_date) ?>&hour=<?= $filter_hour ?>&page=<?= $p ?>"
                   class="btn btn-sm <?= $p==$page ? 'btn-primary' : 'btn-outline' ?>"
                   style="min-width:36px; justify-content:center;"><?= $p ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Hourly Chart Sidebar -->
        <div>
            <div class="card">
                <div class="card-header" style="font-size:0.9rem;">⏰ Votes by Hour (IST)</div>
                <?php if (empty($hourly_data)): ?>
                <div style="color:var(--gray-400); font-size:0.85rem; text-align:center; padding:1rem;">No data yet.</div>
                <?php else: ?>
                    <?php $max_h = max($hourly_data); ?>
                    <?php for ($h = 0; $h < 24; $h++): $cnt = $hourly_data[$h] ?? 0; if ($cnt === 0) continue; ?>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px; font-size:0.78rem;">
                        <div style="color:var(--gray-500); width:50px; flex-shrink:0; font-weight:500;">
                            <?= date('g A', mktime($h, 0, 0)) ?>
                        </div>
                        <div style="flex:1; height:10px; background:var(--gray-100); border-radius:20px; overflow:hidden;">
                            <div style="height:10px; width:<?= round($cnt/$max_h*100) ?>%; background:linear-gradient(90deg,var(--navy),var(--navy-light)); border-radius:20px;"></div>
                        </div>
                        <div style="color:var(--gray-500); width:20px; text-align:right; flex-shrink:0; font-weight:600;"><?= $cnt ?></div>
                    </div>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header" style="font-size:0.9rem;">📋 Summary</div>
                <div style="font-size:0.85rem; color:var(--gray-600); line-height:2.2;">
                    <div style="display:flex; justify-content:space-between;"><span>Total votes</span><strong><?= number_format($total_count) ?></strong></div>
                    <?php if (!empty($hourly_data)):
                        $peak_hr = array_search(max($hourly_data), $hourly_data);
                    ?>
                    <div style="display:flex; justify-content:space-between;"><span>Peak hour</span><strong><?= date('g:00 A', mktime($peak_hr,0,0)) ?> IST</strong></div>
                    <div style="display:flex; justify-content:space-between;"><span>Peak votes</span><strong><?= max($hourly_data) ?></strong></div>
                    <?php endif; ?>
                    <?php if ($first_vote): ?>
                    <div style="display:flex; justify-content:space-between;"><span>First vote</span><strong><?= date('H:i', strtotime($first_vote)) ?> IST</strong></div>
                    <div style="display:flex; justify-content:space-between;"><span>Last vote</span><strong><?= date('H:i', strtotime($last_vote)) ?> IST</strong></div>
                    <?php endif; ?>
                    <div style="margin-top:8px; padding-top:8px; border-top:1px solid var(--gray-100); font-size:0.72rem; color:var(--gray-400);">
                        🕐 All times in IST (UTC+5:30)
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
<footer class="vm-footer"><div>VoteMatrix · J J Magdum College of Engineering · AI &amp; DS Department</div><div class="copyright">© 2025 Subhan Nadaf · All Rights Reserved · Unauthorized copying prohibited</div></footer>
</body>
</html>
