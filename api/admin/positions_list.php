<?php
require __DIR__.'/../../api/auth.php';
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$e = (int)($_GET['e'] ?? 0);
if(!$e){ http_response_code(400); echo json_encode(['error'=>'Missing election id']); exit; }

$E = $pdo->prepare("SELECT id,title,status FROM elections WHERE id=?");
$E->execute([$e]);
$election = $E->fetch();

$P = $pdo->prepare("SELECT id,name FROM positions WHERE election_id=? ORDER BY id");
$P->execute([$e]);
$positions = $P->fetchAll();

echo json_encode(['election'=>$election,'positions'=>$positions]);
