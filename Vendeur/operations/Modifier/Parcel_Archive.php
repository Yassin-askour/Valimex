<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../includes/Parcel_Archive.php';

if (!sellerCanArchiveParcels()) valimexDenyAccess();
valimexRequireFormToken('seller-parcel-archive');

$action = valimexPostText('archive_action');
$parcelId = valimexLocationId($_POST['expedition_id'] ?? null);
$asJson = str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$respond = static function (string $message, int $status) use ($action, $asJson): never {
    if ($asJson) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $status === 200, 'message' => $message], JSON_THROW_ON_ERROR);
    } else {
        $_SESSION[$status === 200 ? 'success' : 'error'] = $message;
        header('Location: ' . Vendeur_URL_ . 'List_Colis' . ($action === 'restore' ? '?archived=1' : ''), true, 303);
    }
    exit;
};
if (!$parcelId || !in_array($action, ['archive', 'restore'], true)) {
    $respond('Sélectionnez un colis et une action valides.', 422);
}

$sellerId = (int) $user_id;
$adminId = (int) ($GLOBALS['valimex_vendor_view']['admin_id'] ?? 0);
$actorRole = $adminId ? 'admin' : 'seller';
$actorId = $adminId ?: $sellerId;
$archiving = $action === 'archive';
try {
    if (!sellerParcelArchivesAvailable($pdo)) {
        $respond('Les archives sont temporairement indisponibles.', 503);
    }
    $pdo->beginTransaction();
    // Lock the parcel so retries and concurrent archive/restore requests agree on its current owner and archive.
    $owned = $pdo->prepare('SELECT tracking_code FROM expeditions WHERE id = ? AND vendeur_id = ? FOR UPDATE');
    $owned->execute([$parcelId, $sellerId]);
    $code = $owned->fetchColumn();
    if ($code === false) {
        $pdo->rollBack();
        $respond('Ce colis est introuvable dans votre espace vendeur.', 404);
    }

    $active = $pdo->prepare('SELECT id FROM seller_parcel_archives WHERE seller_id = ? AND active_expedition_id = ? FOR UPDATE');
    $active->execute([$sellerId, $parcelId]);
    $archiveId = $active->fetchColumn();
    if ($archiving && $archiveId === false) {
        $pdo->prepare('INSERT INTO seller_parcel_archives (seller_id, expedition_id, tracking_code, archived_by_role, archived_by_id)
            VALUES (?, ?, ?, ?, ?)')->execute([$sellerId, $parcelId, $code, $actorRole, $actorId]);
    } elseif (!$archiving && $archiveId !== false) {
        $pdo->prepare('UPDATE seller_parcel_archives SET restored_at = CURRENT_TIMESTAMP(6), restored_by_role = ?, restored_by_id = ?
            WHERE id = ?')->execute([$actorRole, $actorId, $archiveId]);
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $respond(valimexSafeError($error), 500);
}

$respond($archiving ? 'Le colis a été archivé.' : 'Le colis a été restauré dans vos expéditions.', 200);
