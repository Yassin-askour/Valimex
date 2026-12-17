<?php
require "../../Config/config.php";
require '../verify.php';

header("Content-Type: application/json");

$query = $pdo->query("SELECT * FROM active_legacy_parcels WHERE status_code = 'picked_up' ORDER BY id DESC");
$Colis = $query->fetchAll(PDO::FETCH_ASSOC);

foreach ($Colis as &$parcel) $parcel['main_status'] = parcelStatusView($parcel['status_code'], $parcel['statu']);
unset($parcel);
echo json_encode($Colis, JSON_INVALID_UTF8_SUBSTITUTE);
