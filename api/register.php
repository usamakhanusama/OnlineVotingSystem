<?php
// 0) Non-POST request হলে 405 ফেরত দাও (ব্রাউজারে টেস্ট করতে সুবিধা হবে)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405); // Method Not Allowed
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode([
    'error'  => 'Method not allowed',
    'method' => $_SERVER['REQUEST_METHOD']
  ]);
  exit;
}

require __DIR__ . '/../config/db.php';  // এখন DB লোড করো (শুধু POST এলে)
header('Content-Type: application/json; charset=utf-8');

// 1) ইনপুট নাও
$name     = trim($_POST['name'] ?? '');
$mobile   = trim($_POST['mobile'] ?? '');
$username = trim($_POST['username'] ?? '');
$pwd      = trim($_POST['password'] ?? '');
$confirm  = trim($_POST['confirm'] ?? '');
$address  = trim($_POST['address'] ?? '');
$role     = strtoupper(trim($_POST['role'] ?? 'VOTER')); // নিরাপদে uppercase

// 2) ভ্যালিডেশন
if (!$name || !$mobile || !$username || !$pwd || !$confirm || !$address) {
  http_response_code(400);
  echo json_encode(['error' => 'Missing required fields']);
  exit;
}
if (strlen($pwd) < 6) {
  http_response_code(400);
  echo json_encode(['error' => 'Password must be at least 6 characters']);
  exit;
}
if ($pwd !== $confirm) {
  http_response_code(400);
  echo json_encode(['error' => 'Passwords do not match']);
  exit;
}

try {
  // 3) ডুপ্লিকেট চেক
  $st = $pdo->prepare("SELECT id FROM users WHERE username=? OR mobile=? LIMIT 1");
  $st->execute([$username, $mobile]);
  if ($st->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'Username or mobile already exists']);
    exit;
  }

  // 4) হ্যাশ + ইনসার্ট
  $hash = password_hash($pwd, PASSWORD_BCRYPT);

  $ins = $pdo->prepare(
    "INSERT INTO users (name, mobile, username, password_hash, address, role)
     VALUES (?, ?, ?, ?, ?, ?)"
  );
  $ins->execute([$name, $mobile, $username, $hash, $address, $role]);

  echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
} catch (PDOException $e) {
  http_response_code(500);
  echo json_encode(['error' => 'Database error', 'detail' => $e->getMessage()]);
}
