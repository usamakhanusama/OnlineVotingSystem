<?php
// D:\laragon\www\ovs\config\db.php
date_default_timezone_set('Asia/Dhaka');

const DB_HOST = 'localhost';
const DB_NAME = 'ovs';
const DB_USER = 'root';      // Laragon ডিফল্ট
const DB_PASS = '';          // Laragon ডিফল্ট (ফাঁকা)

try{
  $pdo = new PDO(
    'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
    DB_USER, DB_PASS,
    [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]
  );
} catch(PDOException $e){
  http_response_code(500);
  exit('DB Connection failed: '.$e->getMessage());
}
