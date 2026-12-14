<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require_once __DIR__ . '/../Config/Locations.php';

$receiptList = true;
$receptionTitle = 'Bons de réception';
$receptionView = __DIR__ . '/includes/Reception_List.php';
$hubs = $pdo->query("SELECT h.id, h.nom, h.zone_id FROM hubs h ORDER BY h.nom, h.id")->fetchAll();
$createOptions = $pdo->query("SELECT h.id, h.nom, h.zone_id, v.name AS city, z.name AS zone FROM hubs h
    JOIN villes v ON v.id = h.ville_id AND v.zones_id = h.zone_id JOIN zones z ON z.id = h.zone_id
    WHERE h." . VALIMEX_ACTIVE_HUBS . " AND v.statu = 'Active' AND z.statu = 'Active' ORDER BY z.name, h.nom")->fetchAll();
$zones = $pdo->query('SELECT id, name FROM zones ORDER BY name, id')->fetchAll();
$createZones = array_column($createOptions, 'zone', 'zone_id');
$receiptCreateFeedback = ($_GET['ajouter'] ?? null) === '1' ? ($_SESSION['receipt_create_feedback'] ?? []) : [];
unset($_SESSION['receipt_create_feedback']);
$actors = $pdo->query("SELECT DISTINCT 'admin' AS role, u.id, u.name FROM users u
    JOIN bons_reception b ON u.id = b.created_by OR u.id = b.registered_by
    UNION ALL SELECT DISTINCT 'courier', l.id, l.nom_complet FROM livreurs l
    JOIN bons_reception b ON l.id = b.created_by_courier OR l.id = b.registered_by_courier
    ORDER BY name, role, id")->fetchAll();
require __DIR__ . '/includes/Reception_Layout.php';
