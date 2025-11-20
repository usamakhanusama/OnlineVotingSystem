<?php
// D:\laragon\www\ovs\api\admin\election_status.php
require __DIR__.'/../../api/auth.php';
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); exit(json_encode(['error'=>'Forbidden'])); }
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');

$id = (int)($_POST['id'] ?? 0);
$status = strtoupper(trim($_POST['status'] ?? ''));
if(!$id || !in_array($status,['DRAFT','RUNNING','CLOSED'],true)){
  http_response_code(400); echo json_encode(['error'=>'Invalid id/status']); exit;
}
$st = $pdo->prepare("UPDATE elections SET status=? WHERE id=?");
$st->execute([$status,$id]);
echo json_encode(['ok'=>true]);
