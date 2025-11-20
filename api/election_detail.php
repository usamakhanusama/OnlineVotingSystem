<?php
require __DIR__.'/../api/auth.php';
require __DIR__.'/../config/db.php';
header('Content-Type: application/json');

$e = (int)($_GET['e'] ?? 0);
if(!$e){ http_response_code(400); echo json_encode(['error'=>'Missing election id']); exit; }

$ok = $pdo->prepare("SELECT id,title,starts_at,ends_at,status FROM elections
                     WHERE id=? AND status='RUNNING' AND NOW() BETWEEN starts_at AND ends_at");
$ok->execute([$e]);
$ele = $ok->fetch(PDO::FETCH_ASSOC);
if(!$ele){ http_response_code(404); echo json_encode(['error'=>'Election not running']); exit; }

$P = $pdo->prepare("SELECT id,name FROM positions WHERE election_id=? ORDER BY id");
$P->execute([$e]);
$positions = [];
while($p = $P->fetch(PDO::FETCH_ASSOC)){
  $C = $pdo->prepare("SELECT id,name,photo_path FROM candidates WHERE position_id=? ORDER BY id");
  $C->execute([$p['id']]);
  $p['candidates'] = $C->fetchAll(PDO::FETCH_ASSOC);
  $positions[] = $p;
}
echo json_encode(['election'=>$ele, 'positions'=>$positions]);
