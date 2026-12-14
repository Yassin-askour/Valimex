<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Parcel_Receipt.php';

valimexRequireFormToken('confirm-receipt');
$reference = valimexPostText('reference');
$detail = Admin_URL_ . 'Reception?reference=' . rawurlencode($reference);
try {
    parcelReceiptConfirm($pdo, $reference, 'admin');
    message('Le bon de réception est clôturé.', $detail, 'success');
} catch (Throwable $error) {
    message(valimexSafeError($error), $detail, 'error');
}
