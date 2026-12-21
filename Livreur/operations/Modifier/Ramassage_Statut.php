<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Parcel_Actions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT type FROM ramassage WHERE id = ? AND livreur_id = ?');
        $stmt->execute([$id, $user_id]);
        $stock = $stmt->fetchColumn() === 'Stock';
        if ($stock) valimexRequireFormToken('courier-stock-pickup');
        $quantities = $stock ? ($_POST['collected'] ?? null) : null;
        if ($quantities !== null && !is_array($quantities)) throw new DomainException('Les quantités ramassées sont invalides.');
        parcelPickupChange($pdo, $id, valimexPostText('statu'),
            parcelActionDate($_POST['Reporte_Date'] ?? null), valimexPostText('Commentaire'), 'courier', $quantities);
        message('Statut du ramassage enregistré.', $Prev_Page, 'success');
    } catch (Throwable $error) {
        message($error instanceof DomainException ? $error->getMessage() : 'La transition de ramassage n’a pas pu être enregistrée.',
            $Prev_Page, 'error');
    }
}
header('Location: ../dashboard');
exit;

