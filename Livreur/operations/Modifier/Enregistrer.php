<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Parcel_Receipt.php';

valimexRequireFormToken('confirm-receipt');
$reference = valimexPostText('reference');
try {
    parcelReceiptConfirm($pdo, is_string($reference) ? trim($reference) : '', 'courier');
    message('Le bon de réception est enregistré.', $Prev_Page, 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message($error instanceof DomainException ? $error->getMessage() : 'La réception n’a pas pu être enregistrée.',
        $Prev_Page, 'error');
}

