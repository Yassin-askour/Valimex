<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$tracking = valimexPostText('colis_id');
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT r.id, r.statu, r.colis_number FROM ramassage r
        JOIN colis c ON c.ramassage_id = r.ramassage_id AND c.vendeur_id = r.vendeur_id
        WHERE c.colis_id = ? AND FIND_IN_SET(c.colis_id, REPLACE(r.colis_list, \' \', \'\')) FOR UPDATE');
    $stmt->execute([$tracking]);
    $pickup = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare('SELECT status_code FROM colis WHERE colis_id = ? FOR UPDATE');
    $stmt->execute([$tracking]);
    $status = $stmt->fetchColumn();
    if (!$pickup || $status === false) {
        $pdo->rollBack();
        echo json_encode($status === false ? ['success' => false] : ['warning' => true]);
        exit;
    }
    if ($status !== 'at_hub') {
        if (!in_array($status, ['picked_up', 'pickup_assigned', 'pickup_requested'], true)
            || !parcelTransitionAllowed($pdo, 'admin', $status, 'at_hub')) {
            throw new DomainException('Ce colis n’est pas disponible pour la réception.');
        }
        $pdo->prepare("UPDATE colis SET statu = 'Entrepote' WHERE colis_id = ?")->execute([$tracking]);
        $pending = max(0, (int) $pickup['colis_number'] - 1);
        $pdo->prepare('UPDATE ramassage SET statu = ?, colis_number = ? WHERE id = ?')
            ->execute([$pending ? $pickup['statu'] : 'Entrepote', $pending, $pickup['id']]);
    }
    $pdo->commit();
    echo json_encode(['success' => true, 'main_status' => parcelStatusView('at_hub')]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => valimexSafeError($error)]);
}
