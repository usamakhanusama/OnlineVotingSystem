<?php
require __DIR__.'/../../api/auth.php';
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$pos = (int)($_POST['position_id'] ?? 0);
$name= trim($_POST['name'] ?? '');
$mf  = trim($_POST['manifesto'] ?? '');
if(!$pos || !$name){ http_response_code(400); echo json_encode(['error'=>'Missing fields']); exit; }

$photoPath = null;
if(!empty($_FILES['photo']['name'])){
  if($_FILES['photo']['error'] !== UPLOAD_ERR_OK){ http_response_code(400); echo json_encode(['error'=>'Photo upload failed']); exit; }
  if($_FILES['photo']['size'] > 2*1024*1024){ http_response_code(400); echo json_encode(['error'=>'Photo too large (max 2MB)']); exit; }
  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime  = $finfo->file($_FILES['photo']['tmp_name']);
  $map = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
  if(!isset($map[$mime])){ http_response_code(400); echo json_encode(['error'=>'Only JPG/PNG/WEBP allowed']); exit; }

  $dir = __DIR__.'/../../uploads'; if(!is_dir($dir)) mkdir($dir,0777,true);
  $new = time().'-'.bin2hex(random_bytes(4)).'.'.$map[$mime];
  $dst = $dir.'/'.$new;
  if(!move_uploaded_file($_FILES['photo']['tmp_name'],$dst)){ http_response_code(500); echo json_encode(['error'=>'Save failed']); exit; }
  $photoPath = 'uploads/'.$new;
}

$st = $pdo->prepare("INSERT INTO candidates (position_id,name,photo_path,manifesto) VALUES (?,?,?,?)");
$st->execute([$pos,$name,$photoPath,$mf]);
echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);
