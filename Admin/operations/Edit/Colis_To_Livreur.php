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
    $stmt = $pdo->prepare('SELECT livreur_id, livreur, bon_livraison_colis_list, bon_livraison_statu
        FROM bon WHERE bon_livraison = ? FOR UPDATE');
    $stmt->execute([$reference]);
    $manifest = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$manifest) throw new DomainException('Bon de livraison introuvable.');
    $stmt = $pdo->prepare('SELECT id, bon_livraison, status_code FROM colis WHERE colis_id = ? FOR UPDATE');
    $stmt->execute([$code]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$parcel) throw new DomainException('Colis introuvable.');
    if ($parcel['bon_livraison'] === $reference) {
        $pdo->commit();
        echo json_encode(['warning' => 'Ce colis est déjà dans le bon.']);
        exit;
    }
    if ($parcel['bon_livraison']) throw new DomainException('Ce colis est affecté à un autre bon.');
    if ($manifest['bon_livraison_statu'] === 'Brouillon') {
        if (!in_array($parcel['status_code'], ['created', 'at_hub'], true)) {
            throw new DomainException('Ce colis est indisponible pour l’affectation.');
        }
        $pdo->prepare('UPDATE colis SET bon_livraison = ? WHERE id = ?')->execute([$reference, $parcel['id']]);
    } else {
        if ($parcel['status_code'] !== 'at_hub' || !parcelTransitionAllowed($pdo, 'admin', $parcel['status_code'], 'out_for_delivery')) {
            throw new DomainException('Le colis doit être reçu en dépôt avant sa mise en livraison.');
        }
        $pdo->prepare("UPDATE colis SET bon_livraison = ?, livreur_id = ?, livreur_name = ?, encours = 1,
            statu = 'En Cours Livraison' WHERE id = ?")->execute([$reference, $manifest['livreur_id'], $manifest['livreur'], $parcel['id']]);
    }
    $codes = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $manifest['bon_livraison_colis_list'])))));
    if (!in_array($code, $codes, true)) $codes[] = $code;
    $pdo->prepare('UPDATE bon SET bon_livraison_colis_list = ?, num_colis = ? WHERE bon_livraison = ?')
        ->execute([implode(', ', $codes), count($codes), $reference]);
    $pdo->commit();
    echo json_encode(['success' => 'Colis ajouté avec succès.', 'colis' => ['id' => $code]]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['error' => valimexSafeError($error)]);
}
