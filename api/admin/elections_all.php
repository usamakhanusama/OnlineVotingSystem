<?php
require __DIR__.'/../../api/auth.php';
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); echo json_encode([]); exit; }

$st = $pdo->query("SELECT id,title,status FROM elections ORDER BY id DESC");
echo json_encode($st->fetchAll());
