<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$reference = valimexPostText('bon_livraison');
$code = valimexPostText('colis_id');
try {
    if ($reference === '' || $code === '') throw new DomainException('Paramètres manquants.');
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT bon_livraison_colis_list, bon_livraison_statu FROM bon WHERE bon_livraison = ? FOR UPDATE');
    $stmt->execute([$reference]);
    $manifest = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$manifest) throw new DomainException('Bon de livraison introuvable.');
    $stmt = $pdo->prepare('SELECT id, status_code, bon_livraison FROM colis WHERE colis_id = ? FOR UPDATE');
    $stmt->execute([$code]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$parcel || $parcel['bon_livraison'] !== $reference) {
        $pdo->rollBack();
        echo json_encode(['warning' => 'Ce colis ne figure plus sur le bon.']);
        exit;
    }
    if (!in_array($parcel['status_code'], ['created','at_hub','out_for_delivery'], true)) {
        throw new DomainException('Ce colis a déjà quitté l’étape d’affectation.');
    }
    if ($manifest['bon_livraison_statu'] === 'Brouillon' && $parcel['status_code'] !== 'out_for_delivery') {
        $pdo->prepare('UPDATE colis SET bon_livraison = NULL WHERE id = ?')->execute([$parcel['id']]);
    } else {
        $pdo->prepare("UPDATE colis SET bon_livraison = NULL, livreur_id = 0, livreur_name = NULL, encours = 0,
            statu = IF(status_code = 'out_for_delivery', 'Entrepote', statu) WHERE id = ?")->execute([$parcel['id']]);
    }
    $codes = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $manifest['bon_livraison_colis_list'])),
        static fn (string $entry): bool => $entry !== '' && $entry !== $code)));
    $pdo->prepare('UPDATE bon SET bon_livraison_colis_list = ?, num_colis = ? WHERE bon_livraison = ?')
        ->execute([implode(', ', $codes), count($codes), $reference]);
    $pdo->commit();
    echo json_encode(['success' => 'Colis retiré du bon.', 'colis' => ['id' => $code]]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['error' => valimexSafeError($error)]);
}
