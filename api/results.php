<?php
require __DIR__.'/config/db.php';
$e = (int)($_GET['e'] ?? 0);
if(!$e){ die('Missing election id (?e=)'); }

$E = $pdo->prepare("SELECT title,status FROM elections WHERE id=?");
$E->execute([$e]); $einfo = $E->fetch();
if(!$einfo){ die('Election not found'); }
?>
<!doctype html>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Results · <?= htmlspecialchars($einfo['title']) ?></title>
<style>
body{font-family:system-ui;margin:0;background:#f6fbf8}
.wrap{max-width:900px;margin:24px auto;padding:16px}
h1{color:#0e9f6e;margin:0 0 10px}
.card{background:#fff;border:1px solid #e6ece8;border-radius:14px;padding:12px;margin:10px 0}
.badge{padding:2px 8px;border-radius:999px;border:1px solid #b9f2d6;background:#e8fff5;color:#0e9f6e;margin-left:6px}
table{width:100%;border-collapse:collapse;margin-top:8px}
th,td{padding:8px;border-bottom:1px solid #edf2ef;text-align:left}
</style>
<div class="wrap">
  <h1>Results · <?= htmlspecialchars($einfo['title']) ?>
    <small style="font-size:14px;color:#5f6b62">(<?= htmlspecialchars($einfo['status']) ?>)</small>
  </h1>

<?php
// প্রতিটি পজিশনের জন্য ক্যান্ডিডেট + ভোট কাউন্ট আনবো
$sql = "SELECT p.id pid, p.name pname, c.id cid, c.name cname,
               COUNT(b.id) votes
        FROM positions p
        JOIN candidates c ON c.position_id=p.id
        LEFT JOIN ballots b ON b.candidate_id=c.id AND b.election_id=?
        WHERE p.election_id=?
        GROUP BY p.id, c.id
        ORDER BY p.id, votes DESC";
$st = $pdo->prepare($sql); $st->execute([$e,$e]);
$rows = $st->fetchAll();

if(!$rows){ echo '<div class="card">No data.</div>'; exit; }

// গ্রুপ করে দেখাই
$grouped = [];
foreach($rows as $r){ $grouped[$r['pid']]['name']=$r['pname']; $grouped[$r['pid']]['rows'][]=$r; }

foreach($grouped as $pid=>$g){
  echo '<div class="card"><h3 style="margin:4px 0">'.htmlspecialchars($g['name']).'</h3>';
  echo '<table><thead><tr><th>Candidate</th><th>Votes</th></tr></thead><tbody>';
  $first = true;
  foreach($g['rows'] as $r){
    echo '<tr><td>'.htmlspecialchars($r['cname']);
    if($first){ echo ' <span class="badge">Winner</span>'; $first=false; }
    echo '</td><td>'.(int)$r['votes'].'</td></tr>';
  }
  echo '</tbody></table></div>';
}
?>
</div>
