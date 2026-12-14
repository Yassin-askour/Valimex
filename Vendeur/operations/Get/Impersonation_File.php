<?php
require_once __DIR__ . '/../../Config/config.php';
require_once __DIR__ . '/../verify.php';

if (!valimexVendorViewing() || !in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    valimexDenyAccess();
}

$kind = $_GET['kind'] ?? null;
if ($kind === 'label') {
    $format = $_GET['format'] ?? null;
    if (!in_array($format, ['Etiquette_A4', 'Etiquette_10cm', 'Etiquette_Carre'], true)) {
        http_response_code(404);
        exit;
    }
    header('Cache-Control: private, no-store');
    chdir(Cdn_Path_ . 'PDF');
    require Cdn_Path_ . 'PDF/' . $format . '.php';
} else {
    require Cdn_Path_ . 'Private_Document.php';
}
