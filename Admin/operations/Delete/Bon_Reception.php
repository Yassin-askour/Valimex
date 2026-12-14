<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Parcel_Receipt.php';

valimexRequireFormToken('delete-receipt');
$reference = valimexPostText('reference');
$detail = Admin_URL_ . 'Reception?reference=' . rawurlencode($reference);
try {
    parcelReceiptDelete($pdo, $reference);
    message('Le bon vide a été supprimé. Son historique reste consultable.', $detail, 'success');
} catch (Throwable $error) {
    message(valimexSafeError($error), $detail, 'error');
}
