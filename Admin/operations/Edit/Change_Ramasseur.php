<?php
require __DIR__ . '/../../Config/config.php';
$adminUsesPageFlash = true;
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../includes/Pickup_Assignment.php';

valimexRequireFormToken('admin-pickup-list');
try {
    $ids = adminPickupIds();
    $expected = adminPickupExpectedCourier($ids);
    $courierId = valimexLocationId(valimexPostText('livreur_id'));
    if (!$courierId) throw new DomainException('Choisissez un livreur.');

    $pdo->beginTransaction();
    $selection = adminPickupSelection($pdo, $ids, $expected, true);
    $courier = adminPickupCouriers($pdo, $courierId, true)[0] ?? null;
    if (!$courier) throw new DomainException('Ce livreur n’est plus actif ou est introuvable.');
    $issues = adminPickupConflicts($selection, $courier, $expected);
    if ($issues) {
        $pdo->rollBack();
        adminPickupJson(['message' => 'L’affectation a été annulée. Vérifiez les bons signalés.', 'issues' => $issues], 409);
    }
    $history = $pdo->prepare("INSERT INTO historique (code, vendeur_id, livreur_id, statu, commentaire, action_par, date_text)
        VALUES (?, ?, ?, 'Ramassage En Cour', ?, ?, ?)");
    $actor = 'VALIMEX admin : ' . mb_substr((string) ($_SESSION['name'] ?? ''), 0, 230);
    foreach ($selection as $item) {
        $pickup = $item['pickup'];
        adminAssignPickup($pdo, $pickup, $courierId, $courier['nom_complet']);
        $history->execute([$pickup['ramassage_id'], $pickup['vendeur_id'], $courierId,
            'Ramassage attribué à ' . $courier['nom_complet'], $actor, date('d/m/Y H:i')]);
    }
    $pdo->commit();
    $count = count($ids);
    $message = $count === 1 ? '1 ramassage affecté à ' : "$count ramassages affectés à ";
    adminPickupJson(['message' => $message . $courier['nom_complet'] . '.', 'ids' => $ids]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    adminPickupJson(['message' => valimexSafeError($error)], $error instanceof DomainException ? 409 : 500);
}
