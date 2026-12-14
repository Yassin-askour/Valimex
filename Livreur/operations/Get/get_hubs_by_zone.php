<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Locations.php';

header('Content-Type: application/json; charset=UTF-8');
$zoneId = valimexLocationId($_GET['zone_id'] ?? null);
$query = $pdo->prepare("SELECT h.id, h.nom FROM hubs h JOIN livreurs l ON l.hub_id = h.id AND l.zone_id = h.zone_id
    WHERE l.id = ? AND h.zone_id = ? AND h.statut IN ('Active', 'Activer')");
$query->execute([(int) $user_id, $zoneId]);

echo json_encode($query->fetchAll(PDO::FETCH_ASSOC));
