<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../includes/Parcel_Archive.php';
require __DIR__ . '/../../../Config/Parcel_Archive.php';

if (!sellerCanArchiveParcels()) valimexDenyAccess();
valimexRequireFormToken('seller-parcel-archive');
$redirect = Vendeur_URL_ . 'List_Colis';
$id = valimexLocationId($_POST['expedition_id'] ?? null);
if (!$id || ($_POST['archive_action'] ?? 'archive') !== 'archive') {
    parcelArchiveRespond('Sélectionnez un colis et une action valides.', 422, $redirect);
}

$seller = (int) $user_id;
$admin = (int) ($GLOBALS['valimex_vendor_view']['admin_id'] ?? 0);
try {
    $message = parcelArchiveChange($pdo, 'expeditions', $id, 'archive', $admin ? 'admin' : 'seller', $admin ?: $seller, $seller);
    parcelArchiveRespond($message, 200, $redirect);
} catch (OutOfBoundsException $error) {
    parcelArchiveRespond($error->getMessage(), 404, $redirect);
} catch (DomainException $error) {
    parcelArchiveRespond($error->getMessage(), 409, $redirect);
} catch (Throwable $error) {
    parcelArchiveRespond(valimexSafeError($error), 500, $redirect);
}
