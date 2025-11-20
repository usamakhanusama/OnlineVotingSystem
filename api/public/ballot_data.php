<?php
// api/public/ballot_data.php
require __DIR__ . '/../../api/auth.php'; // login চাই
require __DIR__ . '/../../config/db.php';
header('Content-Type: application/json');

$uid = (int)($_SESSION['user_id'] ?? 0);
$e   = (int)($_GET['e'] ?? 0);
if(!$uid || !$e){ http_response_code(400); echo json_encode(['error'=>'Missing']); exit; }

// Election RUNNING + সময় উইন্ডো চেক
$E = $pdo->prepare("SELECT id,title,status,starts_at,ends_at FROM elections WHERE id=?");
$E->execute([$e]);
$election = $E->fetch(PDO::FETCH_ASSOC);
if(!$election || $election['status']!=='RUNNING'){
  http_response_code(400); echo json_encode(['error'=>'Election not RUNNING']); exit;
}
$now = date('Y-m-d H:i:s');
if (($election['starts_at'] && $now < $election['starts_at']) ||
    ($election['ends_at']   && $now > $election['ends_at'])) {
  http_response_code(400); echo json_encode(['error'=>'Out of voting window']); exit;
}

// User-এর আগের ভোট কোন কোন position-এ আছে
$VB = $pdo->prepare("SELECT position_id, candidate_id FROM ballots WHERE election_id=? AND user_id=?");
$VB->execute([$e, $uid]);
$voted = [];
foreach($VB as $row){ $voted[(int)$row['position_id']] = (int)$row['candidate_id']; }

// Positions + Candidates
$PC = $pdo->prepare("
  SELECT p.id AS position_id, p.name AS position_name,
         c.id AS candidate_id, c.name AS candidate_name, c.photo_path, c.manifesto
  FROM positions p
  JOIN candidates c ON c.position_id = p.id
  WHERE p.election_id = ?
  ORDER BY p.id, c.id
");
$PC->execute([$e]);

$positions = [];
foreach($PC as $r){
  $pid = (int)$r['position_id'];
  if(!isset($positions[$pid])){
    $positions[$pid] = [
      'id' => $pid,
      'name' => $r['position_name'],
      'voted_candidate_id' => $voted[$pid] ?? null,
      'candidates' => []
    ];
  }
  $positions[$pid]['candidates'][] = [
    'id' => (int)$r['candidate_id'],
    'name' => $r['candidate_name'],
    'photo_path' => $r['photo_path'],
    'manifesto'  => $r['manifesto']
  ];
}

echo json_encode([
  'election'  => ['id'=>$election['id'],'title'=>$election['title']],
  'positions' => array_values($positions)
]);
