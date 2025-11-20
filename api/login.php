<?php
// JSON/API mode (for fetch)
require __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['error' => 'Method not allowed', 'method' => $_SERVER['REQUEST_METHOD']]);
  exit;
}

$identifier = trim($_POST['username'] ?? '');
$password   = trim($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
  http_response_code(400);
  echo json_encode(['error' => 'Username/Mobile এবং Password দিতে হবে']);
  exit;
}

try {
  $st = $pdo->prepare(
    "SELECT id, name, username, mobile, password_hash, role
     FROM users
     WHERE username = ? OR mobile = ?
     LIMIT 1"
  );
  $st->execute([$identifier, $identifier]);
  $user = $st->fetch(PDO::FETCH_ASSOC);

  if (!$user || !password_verify($password, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['error' => 'ভুল ইউজারনেম/পাসওয়ার্ড']);
    exit;
  }

  $_SESSION['user_id'] = (int)$user['id'];
  $_SESSION['username'] = $user['username'];
  $_SESSION['role']     = $user['role'];

  echo json_encode(['ok' => true, 'redirect' => '/dashboard.php']);

} catch (PDOException $e) {
  http_response_code(500);
  echo json_encode(['error' => 'Server error']);
}
