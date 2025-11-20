<?php
// api/vote_cast.php
require __DIR__ . '/config/db.php';
require __DIR__ . '/api/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
  http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit;
}

$uid = (int)($_SESSION['user_id'] ?? 0);
$election_id = (int)($_POST['election_id'] ?? 0);
$position_id = (int)($_POST['position_id'] ?? 0);
$candidate_id= (int)($_POST['candidate_id'] ?? 0);
if(!$uid || !$election_id || !$position_id || !$candidate_id){
  http_response_code(400); echo json_encode(['error'=>'Missing fields']); exit;
}

// Election RUNNING + সময় চেক
$E = $pdo->prepare("SELECT status,starts_at,ends_at FROM elections WHERE id=?");
$E->execute([$election_id]);
$ek = $E->fetch(PDO::FETCH_ASSOC);
if(!$ek || $ek['status']!=='RUNNING'){ http_response_code(400); echo json_encode(['error'=>'Election not RUNNING']); exit; }
$now = date('Y-m-d H:i:s');
if (($ek['starts_at'] && $now < $ek['starts_at']) || ($ek['ends_at'] && $now > $ek['ends_at'])){
  http_response_code(400); echo json_encode(['error'=>'Out of voting window']); exit;
}

// candidate → position → election মিলছে কি না
$C = $pdo->prepare("SELECT c.id, p.id AS pid, p.election_id AS eid
                    FROM candidates c JOIN positions p ON p.id=c.position_id
                    WHERE c.id=?");
$C->execute([$candidate_id]);
$rel = $C->fetch(PDO::FETCH_ASSOC);
if(!$rel || (int)$rel['pid'] !== $position_id || (int)$rel['eid'] !== $election_id){
  http_response_code(400); echo json_encode(['error'=>'Invalid candidate/position/election']); exit;
}
$E = $pdo->prepare("SELECT status,starts_at,ends_at FROM elections WHERE id=?");
$E->execute([$election_id]); $ek = $E->fetch();
$now = date('Y-m-d H:i:s');
if(!$ek || $ek['status']!=='RUNNING' ||
   ($ek['starts_at'] && $now < $ek['starts_at']) ||
   ($ek['ends_at']   && $now > $ek['ends_at'])) {
  http_response_code(400); echo json_encode(['error'=>'Not in voting time']); exit;
}


// insert (unique user+position)
try{
  $ins = $pdo->prepare("INSERT INTO ballots (election_id, position_id, candidate_id, user_id)
                        VALUES (?,?,?,?)");
  $ins->execute([$election_id,$position_id,$candidate_id,$uid]);
  echo json_encode(['ok'=>true]);
} catch(PDOException $e){
  // duplicate vote
  if($e->getCode()==='23000'){ http_response_code(409); echo json_encode(['error'=>'Already voted']); }
  else{ http_response_code(500); echo json_encode(['error'=>'Server error']); }
}
