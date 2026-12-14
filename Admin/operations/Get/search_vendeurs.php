<?php
require "../../Config/config.php";
require '../verify.php';

$q = $_GET['q'] ?? '';
if(strlen($q) < 2) { echo json_encode([]); exit; }

// N9lbo f nom_store wla code_vendeur
$stmt = $pdo->prepare("SELECT id, nom_store as text, code_vendeur FROM vendeurs WHERE nom_store LIKE ? OR code_vendeur LIKE ? LIMIT 20");
$search = "%$q%";
$stmt->execute([$search, $search]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = [];
foreach($results as $r) {
    // Tbiyn smiot store + code bach tji pro (ex: Diamora | D3296)
    $data[] = ['id' => $r['id'], 'text' => $r['text'] . ' | ' . $r['code_vendeur']];
}

echo json_encode($data);
?>