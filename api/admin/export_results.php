<?php
require __DIR__.'/../config/db.php';
$e = (int)($_GET['e'] ?? 0);
if(!$e){ die('Missing e'); }
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=results_e'.$e.'.csv');

$out = fopen('php://output','w');
fputcsv($out, ['Position','Candidate','Votes']);
$sql = "SELECT p.name position, c.name candidate, COUNT(b.id) votes
        FROM positions p JOIN candidates c ON c.position_id=p.id
        LEFT JOIN ballots b ON b.candidate_id=c.id AND b.election_id=?
        WHERE p.election_id=? GROUP BY p.id, c.id ORDER BY p.id, votes DESC";
$st = $pdo->prepare($sql); $st->execute([$e,$e]);
while($r = $st->fetch(PDO::FETCH_ASSOC)){ fputcsv($out, [$r['position'],$r['candidate'],$r['votes']]); }
fclose($out);
