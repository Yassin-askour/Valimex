<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Admin_Parcel_Status.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$references = array_values(array_unique(array_filter(array_map('trim', explode(',', valimexPostText('Ramassage_id'))))));
$courierId = (int) explode('|', valimexPostText('Livreur_id'), 2)[0];
try {
    if (!$references || !$courierId) throw new DomainException('Données invalides.');
    $pdo->beginTransaction();
    $findCourier = $pdo->prepare("SELECT nom_complet FROM livreurs WHERE id = ? AND statut = 'Active'");
    $findCourier->execute([$courierId]);
    $courierName = $findCourier->fetchColumn();
    if (!$courierName) throw new DomainException('Livreur indisponible.');
    $keys = implode(',', array_fill(0, count($references), '?'));
    $stmt = $pdo->prepare("SELECT * FROM ramassage WHERE ramassage_id IN ($keys) ORDER BY id FOR UPDATE");
    $stmt->execute($references);
    $pickups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($pickups) !== count($references)) throw new DomainException('Un ramassage est introuvable.');

    foreach ($pickups as $pickup) {
        adminAssignPickup($pdo, $pickup, $courierId, $courierName);
        if ($pickup['statu'] !== 'Ramassage En Cour' || (int) $pickup['livreur_id'] !== $courierId) {
            $pdo->prepare("INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text)
                VALUES (?, ?, 'Ramassage En Cour', ?, 'VALIMEX admin', ?)")
                ->execute([$pickup['ramassage_id'], $pickup['vendeur_id'], 'Ramassage attribué à ' . $courierName, date('d/m/Y H:i')]);
        }
    }
    $pdo->commit();
    message('Ramassages affectés.', $Prev_Page, 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    message(valimexSafeError($error), $Prev_Page, 'error');
}
