<?php
require "../../Config/config.php";
require '../verify.php';

header("Content-Type: application/json");

$query = $pdo->query("SELECT * FROM ramassage WHERE statu = 'Ramassé' ORDER BY id DESC");
$Ramassages = $query->fetchAll(PDO::FETCH_ASSOC);

// Convert status to appropriate class for styling
$classList = [
    "Pending" => "warning",
    "Ramassé" => "Ramasse",
    "Entrepote" => "Entrepote",
    "Cancelled" => "danger"
];

foreach ($Ramassages as &$ramassage) {
    $ramassage["class"] = $classList[$ramassage["statu"]] ?? "secondary";
}

echo json_encode($Ramassages);
