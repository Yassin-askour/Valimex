<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Courier_Manifest.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
try {
    echo json_encode(valimexCourierManifestEntry($pdo, (int) $user_id, valimexPostText('bon_livraison'), valimexPostText('colis_id'), false));
} catch (DomainException $error) {
    echo json_encode(['error' => $error->getMessage()]);
} catch (PDOException $error) {
    echo json_encode(['error' => 'La modification du bon a échoué.']);
}

