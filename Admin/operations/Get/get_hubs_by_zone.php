<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Locations.php';

header('Content-Type: application/json; charset=UTF-8');
$zoneId = valimexLocationId($_GET['zone_id'] ?? null);
$query = $pdo->prepare('SELECT id, nom FROM hubs WHERE zone_id = ? AND ' . VALIMEX_ACTIVE_HUBS . ' ORDER BY nom, id');
$query->execute([$zoneId]);

echo json_encode($query->fetchAll(PDO::FETCH_ASSOC));
