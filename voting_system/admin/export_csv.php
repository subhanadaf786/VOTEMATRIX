<?php
require_once '../includes/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$filter_election = intval($_GET['election'] ?? 0);
$filter_date     = $_GET['date'] ?? '';
$filter_hour     = isset($_GET['hour']) ? intval($_GET['hour']) : -1;

// Build WHERE
$where = "WHERE v.election_id = $filter_election";
if ($filter_date) {
    $where .= " AND DATE(CONVERT_TZ(v.voted_at,'+00:00','+05:30')) = '".mysqli_real_escape_string($conn,$filter_date)."'";
}
if ($filter_hour >= 0) {
    $where .= " AND HOUR(CONVERT_TZ(v.voted_at,'+00:00','+05:30')) = $filter_hour";
}

// Fetch all vote data with full details
$sql = "SELECT
            v.id                                                        AS vote_id,
            e.title                                                     AS election,
            vr.voter_id                                                 AS voter_id,
            vr.full_name                                                AS voter_name,
            vr.email                                                    AS voter_email,
            vr.phone                                                    AS voter_phone,
            c.name                                                      AS voted_for,
            c.party                                                     AS party,
            v.receipt_id                                                AS receipt_id,
            DATE(CONVERT_TZ(v.voted_at,'+00:00','+05:30'))             AS vote_date_ist,
            TIME_FORMAT(CONVERT_TZ(v.voted_at,'+00:00','+05:30'),'%h:%i:%s %p') AS vote_time_ist,
            CONVERT_TZ(v.voted_at,'+00:00','+05:30')                  AS full_timestamp_ist
        FROM votes v
        JOIN voters vr  ON v.voter_id     = vr.id
        JOIN candidates c ON v.candidate_id = c.id
        JOIN elections e  ON v.election_id  = e.id
        $where
        ORDER BY v.voted_at ASC";

$res = mysqli_query($conn, $sql);

// Get election name for filename
$election_name = 'all';
if ($filter_election) {
    $en = mysqli_fetch_assoc(mysqli_query($conn, "SELECT title FROM elections WHERE id=$filter_election"));
    if ($en) $election_name = preg_replace('/[^a-zA-Z0-9_]/', '_', $en['title']);
}

$filename = "votes_" . $election_name . "_" . date('d-M-Y_H-i') . "_IST.csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');

// UTF-8 BOM for Excel compatibility
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

// CSV Headers
fputcsv($out, [
    'Vote ID',
    'Receipt ID',
    'Election',
    'Voter ID',
    'Voter Name',
    'Voter Email',
    'Voter Phone',
    'Voted For',
    'Party',
    'Date (IST)',
    'Time (IST)',
    'Full Timestamp (IST)'
]);

// CSV Rows
$count = 0;
while ($row = mysqli_fetch_assoc($res)) {
    $count++;
    fputcsv($out, [
        $row['vote_id'],
        $row['receipt_id'] ?? 'N/A',
        $row['election'],
        $row['voter_id'],
        $row['voter_name'],
        $row['voter_email'] ?? '',
        $row['voter_phone'] ?? '',
        $row['voted_for'],
        $row['party'],
        $row['vote_date_ist'],
        $row['vote_time_ist'],
        $row['full_timestamp_ist'] . ' IST'
    ]);
}

// Summary footer
fputcsv($out, []);
fputcsv($out, ['--- SUMMARY ---']);
fputcsv($out, ['Total Votes Exported', $count]);
fputcsv($out, ['Election Filter', $election_name]);
fputcsv($out, ['Date Filter', $filter_date ?: 'All dates']);
fputcsv($out, ['Hour Filter', $filter_hour >= 0 ? date('g:00 A', mktime($filter_hour,0,0)).' IST' : 'All hours']);
fputcsv($out, ['Exported At', date('d M Y, h:i:s A') . ' IST']);
fputcsv($out, ['Timezone', 'IST (India Standard Time, UTC+5:30)']);

fclose($out);
exit();
?>
