<?php
require __DIR__.'/config/db.php';
$st = $pdo->query("SELECT id,title,status,
  DATE_FORMAT(starts_at,'%Y-%m-%d %H:%i') s,
  DATE_FORMAT(ends_at,'%Y-%m-%d %H:%i') e
  FROM elections ORDER BY id DESC");
$rows = $st->fetchAll();
?>
<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Available Elections</title>
<style>
body{font-family:system-ui;background:#f6fbf8;margin:0}
.wrap{max-width:800px;margin:24px auto;padding:16px}
h1{color:#0e9f6e;margin:0 0 10px}
.card{background:#fff;border:1px solid #e6ece8;border-radius:14px;padding:12px;margin:10px 0}
.badge{padding:2px 8px;border-radius:999px;border:1px solid #b9f2d6;background:#e8fff5;color:#0e9f6e;margin-left:6px}
a.btn{display:inline-block;background:#0e9f6e;color:#fff;padding:8px 12px;border-radius:10px;text-decoration:none}
</style>
<div class="wrap">
  <h1>Available Elections</h1>
  <?php if(!$rows){ echo '<div class="card">No elections</div>'; exit; } ?>
  <?php foreach($rows as $r): ?>
    <div class="card">
      <h3 style="margin:4px 0">
        <?= htmlspecialchars($r['title']) ?>
        <small class="badge"><?= htmlspecialchars($r['status']) ?></small>
      </h3>
      <div style="color:#5f6b62;font-size:14px">Time: <?= $r['s'] ?> → <?= $r['e'] ?></div>
      <div style="margin-top:8px">
        <a class="btn" href="/vote.php?e=<?= (int)$r['id'] ?>">Go vote</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>
