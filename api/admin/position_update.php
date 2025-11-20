<?php
require __DIR__.'/../../api/auth.php';
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$id = (int)($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
if(!$id || !$name){ http_response_code(400); echo json_encode(['error'=>'Missing fields']); exit; }

$st = $pdo->prepare("UPDATE positions SET name=? WHERE id=?");
$st->execute([$name,$id]);
echo json_encode(['ok'=>true]);
