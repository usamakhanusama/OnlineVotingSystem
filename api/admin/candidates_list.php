<?php
require __DIR__.'/../../api/auth.php';
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$p = (int)($_GET['p'] ?? 0);
if(!$p){ http_response_code(400); echo json_encode(['error'=>'Missing position id']); exit; }

$P = $pdo->prepare("SELECT p.id,p.name,p.election_id, e.title, e.status, e.id AS eid
                    FROM positions p JOIN elections e ON e.id=p.election_id
                    WHERE p.id=?");
$P->execute([$p]);
$meta = $P->fetch();
if(!$meta){ http_response_code(404); echo json_encode(['error'=>'Position not found']); exit; }

$C = $pdo->prepare("SELECT id,name,photo_path,manifesto FROM candidates WHERE position_id=? ORDER BY id");
$C->execute([$p]);
echo json_encode([
  'position'=>['id'=>$meta['id'],'name'=>$meta['name']],
  'election'=>['id'=>$meta['eid'],'title'=>$meta['title'],'status'=>$meta['status']],
  'candidates'=>$C->fetchAll()
]);
