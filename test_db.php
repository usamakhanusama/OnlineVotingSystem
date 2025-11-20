 <?php
require __DIR__.'/config/db.php';
echo "Connected<br>";
echo "Users: ".$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
