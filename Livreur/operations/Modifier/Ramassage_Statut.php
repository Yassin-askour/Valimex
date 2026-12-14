<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Parcel_Actions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        parcelPickupChange($pdo, (int) ($_POST['id'] ?? 0), (string) ($_POST['statu'] ?? ''),
            parcelActionDate($_POST['Reporte_Date'] ?? null), trim((string) ($_POST['Commentaire'] ?? '')), 'courier');
        message('Statut du ramassage enregistré.', $Prev_Page, 'success');
    } catch (Throwable $error) {
        message($error instanceof DomainException ? $error->getMessage() : 'La transition de ramassage n’a pas pu être enregistrée.',
            $Prev_Page, 'error');
    }
}
header('Location: ../dashboard');
exit;

