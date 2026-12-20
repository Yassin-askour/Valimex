<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

$key = $_GET['document'] ?? '';
$documents = ['Bons_Livraison', 'Bon_Paiement', 'Bon_Retour', 'Bon_Verification', 'Etiquette_A4', 'Etiquette_10cm'];
if (!is_string($key) || !in_array($key, $documents, true)) {
    http_response_code(404);
    exit('Document introuvable.');
}

// The existing PDF handlers recheck ownership. Serve them on the courier origin so they receive its session cookie.
$pdfDirectory = __DIR__ . '/../../../Cdn/PDF';
chdir($pdfDirectory);
require $pdfDirectory . '/' . $key . '.php';
