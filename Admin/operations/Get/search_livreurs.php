<?php
require "../../Config/config.php";
require '../verify.php';

$q = $_GET['q'] ?? '';
if(strlen($q) < 2) { echo json_encode([]); exit; }

$stmt = $pdo->prepare("SELECT id, nom_complet as text FROM livreurs WHERE nom_complet LIKE ? LIMIT 20");
$search = "%$q%";
$stmt->execute([$search]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($results);
?>