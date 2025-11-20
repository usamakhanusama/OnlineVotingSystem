<?php
require __DIR__.'/../../api/auth.php';
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$election_id = (int)($_POST['election_id'] ?? 0);
$name = trim($_POST['name'] ?? '');
if(!$election_id || !$name){ http_response_code(400); echo json_encode(['error'=>'Missing fields']); exit; }

$st = $pdo->prepare("INSERT INTO positions (election_id,name) VALUES (?,?)");
$st->execute([$election_id,$name]);
echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);
