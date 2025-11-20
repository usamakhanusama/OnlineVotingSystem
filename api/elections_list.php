 <?php
require __DIR__.'/../api/auth.php';
require __DIR__.'/../config/db.php';
header('Content-Type: application/json');

$st = $pdo->query("SELECT id,title,starts_at,ends_at FROM elections
                   WHERE status='RUNNING' AND NOW() BETWEEN starts_at AND ends_at
                   ORDER BY starts_at DESC");
echo json_encode($st->fetchAll(PDO::FETCH_ASSOC));
