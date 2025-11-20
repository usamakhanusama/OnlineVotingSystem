<?php
require __DIR__.'/../api/auth.php';
require __DIR__.'/../config/db.php';
header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
$election_id = (int)($payload['election_id'] ?? 0);
$choices = $payload['choices'] ?? [];
$user_id = (int)($_SESSION['user_id'] ?? 0);

if(!$election_id || !$user_id || !is_array($choices) || !count($choices)){
  http_response_code(400); echo json_encode(['error'=>'Invalid payload']); exit;
}

try{
  $pdo->beginTransaction();

  // ইলেকশন রানিং আছে কিনা
  $st = $pdo->prepare("SELECT id FROM elections WHERE id=? AND status='RUNNING' AND NOW() BETWEEN starts_at AND ends_at");
  $st->execute([$election_id]);
  if(!$st->fetch()){ throw new Exception('Election not running'); }

  foreach($choices as $c){
    $pos = (int)($c['position_id'] ?? 0);
    $cid = (int)($c['candidate_id'] ?? 0);
    if(!$pos || !$cid) continue;

    // পজিশন-প্রার্থী ভ্যালিড কিনা
    $chk = $pdo->prepare("SELECT c.id FROM candidates c JOIN positions p ON p.id=c.position_id
                          WHERE c.id=? AND p.id=? AND p.election_id=?");
    $chk->execute([$cid, $pos, $election_id]);
    if(!$chk->fetch()){ throw new Exception('Invalid candidate/position'); }

    // এক পজিশনে এক ভোট (unique key আছে), ডুপ্লিকেটে Exception হবে
    $ins = $pdo->prepare("INSERT INTO ballots (election_id,position_id,candidate_id,user_id)
                          VALUES (?,?,?,?)");
    $ins->execute([$election_id,$pos,$cid,$user_id]);
  }

  $pdo->commit();
  echo json_encode(['ok'=>true]);

} catch(Exception $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  http_response_code(400);
  echo json_encode(['error'=>$e->getMessage()]);
}
// vote.php-এর ভেতরে, ইনসার্টের আগে
$E = $pdo->prepare("SELECT status, starts_at, ends_at FROM elections WHERE id=?");
$E->execute([$election_id]);
$ek = $E->fetch();
if(!$ek || $ek['status']!=='RUNNING'){
  http_response_code(400); echo json_encode(['error'=>'Election not RUNNING']); exit;
}
$now = date('Y-m-d H:i:s');
if (($ek['starts_at'] && $now < $ek['starts_at']) || ($ek['ends_at'] && $now > $ek['ends_at'])){
  http_response_code(400); echo json_encode(['error'=>'Out of voting window']); exit;
}
