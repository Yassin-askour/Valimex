<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

$code = $_POST['tracking_code'] ?? $_POST['Coli_id'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_string($code) && $code !== '') {
    $stmt = $pdo->prepare("UPDATE expeditions SET statut = 'En Attente'
        WHERE tracking_code = ? AND vendeur_id = ? AND status_code = 'draft' AND is_archive = 0");
    $stmt->execute([$code, $user_id]);
    if ($stmt->rowCount() === 1) {
        message('Colis enregistré.', $Prev_Page, 'success');
    }
    message('Ce brouillon n’est plus disponible.', $Prev_Page, 'error');
}
header('Location: ' . $Prev_Page);
exit;

