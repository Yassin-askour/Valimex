<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Managed_Accounts.php';

valimexRequireFormToken('admin-courier-status');
$id = valimexLocationId($_POST['Livreur_id'] ?? null);
$action = valimexPostText('Livreur_Action');
if (!$id || !in_array($action, ['Active', 'Inactive', 'Supprimer'], true)) {
    message('Compte ou statut invalide.', $Prev_Page, 'error');
}
try {
    valimexSetManagedStatus($pdo, 'courier', $id, $action === 'Active', (int) $user_id);
    message('Le statut du livreur a été enregistré.', $Prev_Page, 'success');
} catch (Throwable $error) {
    message(valimexSafeError($error), $Prev_Page, 'error');
}
