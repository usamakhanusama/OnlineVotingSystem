<?php
// D:\laragon\www\ovs\api\admin\elections_all_full.php
require __DIR__.'/../../api/auth.php';
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ http_response_code(403); exit(json_encode([])); }
require __DIR__.'/../../config/db.php';
header('Content-Type: application/json');

$st = $pdo->query("SELECT id,title,status,
       DATE_FORMAT(starts_at,'%Y-%m-%d %H:%i') AS starts_at,
       DATE_FORMAT(ends_at,'%Y-%m-%d %H:%i')   AS ends_at
       FROM elections ORDER BY id DESC");
echo json_encode($st->fetchAll());
