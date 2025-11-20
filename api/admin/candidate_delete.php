<?php
require __DIR__.'/../../api/auth.php';
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$id = (int)($_POST['id'] ?? 0);
if(!$id){ http_response_code(400); echo json_encode(['error'=>'Missing id']); exit; }

$st = $pdo->prepare("DELETE FROM candidates WHERE id=?");
$st->execute([$id]);
echo json_encode(['ok'=>true]);
