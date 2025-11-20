<?php
require __DIR__.'/config/db.php';

// 1) কোন election নেবো
$e = isset($_GET['e']) ? (int)$_GET['e'] : 0;
if(!$e){
  // সর্বশেষ CLOSED > RUNNING > যেটা আছে সেটি
  $e = (int)($pdo->query("SELECT id FROM elections WHERE status='CLOSED' ORDER BY id DESC LIMIT 1")->fetchColumn()
     ?: $pdo->query("SELECT id FROM elections WHERE status='RUNNING' ORDER BY id DESC LIMIT 1")->fetchColumn()
     ?: $pdo->query("SELECT id FROM elections ORDER BY id DESC LIMIT 1")->fetchColumn());
}

if(!$e){ die('No election found.'); }

$E = $pdo->prepare("SELECT id,title,status,
  DATE_FORMAT(starts_at,'%Y-%m-%d %H:%i') s,
  DATE_FORMAT(ends_at,'%Y-%m-%d %H:%i') e
  FROM elections WHERE id=?");
$E->execute([$e]); $einfo = $E->fetch(PDO::FETCH_ASSOC);
if(!$einfo){ die('Election not found'); }

// 2) পজিশন/ক্যান্ডিডেট + ভোট
$sql = "SELECT p.id pid, p.name pname, c.id cid, c.name cname,
               COUNT(b.id) votes
        FROM positions p
        LEFT JOIN candidates c ON c.position_id=p.id
        LEFT JOIN ballots b ON b.candidate_id=c.id AND b.election_id=?
        WHERE p.election_id=?
        GROUP BY p.id, c.id
        ORDER BY p.id, votes DESC, c.name ASC";
$st = $pdo->prepare($sql); $st->execute([$e,$e]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

// গ্রুপিং
$grouped = [];
foreach($rows as $r){
  $pid = (int)$r['pid'];
  if(!isset($grouped[$pid])) $grouped[$pid] = ['name'=>$r['pname'], 'rows'=>[]];
  if($r['cid']!==null){ // ক্যান্ডিডেট থাকলেই পুশ
    $grouped[$pid]['rows'][] = $r;
  }
}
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
.muted{color:#5f6b62}
</style>
<div class="wrap">
  <h1>Results · <?= htmlspecialchars($einfo['title']) ?>
    <small class="muted">(<?= htmlspecialchars($einfo['status']) ?> · <?= $einfo['s'] ?> → <?= $einfo['e'] ?>)</small>
  </h1>

<?php
if(!$grouped){
  echo '<div class="card">No positions/candidates for this election.</div>'; exit;
}
foreach($grouped as $pid=>$g){
  echo '<div class="card"><h3 style="margin:4px 0">'.htmlspecialchars($g['name']).'</h3>';
  if(empty($g['rows'])){
    echo '<div class="muted">No candidates under this position.</div></div>'; continue;
  }
  echo '<table><thead><tr><th>Candidate</th><th>Votes</th></tr></thead><tbody>';
  $first=true;
  foreach($g['rows'] as $r){
    echo '<tr><td>'.htmlspecialchars($r['cname']);
    if($first){ echo ' <span class="badge">Winner</span>'; $first=false; }
    echo '</td><td>'.(int)$r['votes'].'</td></tr>';
  }
  echo '</tbody></table></div>';
}
?>
</div>
