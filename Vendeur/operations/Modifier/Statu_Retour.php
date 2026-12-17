<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . Vendeur_URL_ . 'dashboard');
    exit;
}

header('Content-Type: application/json; charset=utf-8');
$data = json_decode(file_get_contents('php://input'), true);
$code = $data['tracking_code'] ?? $data['id'] ?? null;
$status = $data['statut'] ?? $data['statu'] ?? null;

if (!is_string($code) || $code === '' || !is_string($status) || $status === '') {
    echo json_encode(['success' => false, 'error' => 'Données manquantes (Code ou Statut)']);
    exit;
}

$previousStatus = [
    'Demande Retour' => 'Retour Entrepot',
    'Retourné' => 'Demande Retour',
];
if (!isset($previousStatus[$status])) {
    echo json_encode(['success' => false, 'error' => 'Statut de retour invalide.']);
    exit;
}

try {
    $pdo->beginTransaction();
    $parcel = $pdo->prepare('SELECT statut FROM expeditions WHERE tracking_code = ? AND vendeur_id = ? AND is_archive = 0 FOR UPDATE');
    $parcel->execute([$code, $user_id]);
    $currentStatus = $parcel->fetchColumn();

    if ($currentStatus === $status) {
        $pdo->commit();
        echo json_encode(['success' => true]);
        exit;
    }
    if ($currentStatus !== $previousStatus[$status]) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Colis introuvable ou transition de retour indisponible.']);
        exit;
    }

    $update = $pdo->prepare('UPDATE expeditions SET statut = ? WHERE tracking_code = ? AND vendeur_id = ?');
    $update->execute([$status, $code, $user_id]);

    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
    $formatter->setPattern('EEEE d MMMM y, à HH:mm');
    $dateText = ucfirst($formatter->format(new DateTime()));
    $history = $pdo->prepare('INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text)
        VALUES (?, ?, ?, ?, ?, ?)');
    $history->execute([$code, $user_id, $status, '', 'VALIMEX Vendeur : ' . $nom_store, $dateText]);

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('VALIMEX seller return failed (' . $error->getCode() . ').');
    echo json_encode(['success' => false, 'error' => 'Erreur lors de la modification en base de données']);
}
