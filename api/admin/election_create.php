<?php
require __DIR__.'/../../api/auth.php';
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');
if(($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$title = trim($_POST['title'] ?? '');
$starts= trim($_POST['starts_at'] ?? '');
$ends  = trim($_POST['ends_at'] ?? '');
$status= trim($_POST['status'] ?? 'DRAFT');

if(!$title || !$starts || !$ends){ http_response_code(400); echo json_encode(['error'=>'Missing fields']); exit; }

$st = $pdo->prepare("INSERT INTO elections (title,starts_at,ends_at,status) VALUES (?,?,?,?)");
$st->execute([$title,$starts,$ends,$status]);
echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);
