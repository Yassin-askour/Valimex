<?php
require __DIR__ . '/../Config/config.php';
require __DIR__ . '/../operations/verify.php';
require __DIR__ . '/../../Config/Parcel_Archive.php';

[$permission, $page] = match ($archiveAction) {
    'archive' => ['operations/Edit/Archive_Colis', 'Liste_Colis'],
    'restore' => ['operations/Edit/Restore_Parcel', 'Archive_Colis'],
    'delete' => ['operations/Delete/Purge_Parcel', 'Archive_Colis'],
};
if (!valimexCanRoute('admin', $page) || !valimexCanRoute('admin', $permission, 'POST')) valimexDenyAccess();
valimexRequireFormToken('admin-parcel-' . $archiveAction);

$redirect = Admin_URL_ . $page;
$id = valimexLocationId($_POST['expedition_id'] ?? null);
$source = valimexPostText('parcel_source');
if (!$id || !in_array($source, ['expeditions', 'colis'], true)) {
    parcelArchiveRespond('Sélectionnez un colis valide.', 422, $redirect);
}
try {
    $message = parcelArchiveChange($pdo, $source, $id, $archiveAction, 'admin', (int) $user_id, confirmation: valimexPostText('confirmation'));
    parcelArchiveRespond($message, 200, $redirect);
} catch (OutOfBoundsException $error) {
    parcelArchiveRespond($error->getMessage(), 404, $redirect);
} catch (DomainException $error) {
    parcelArchiveRespond($error->getMessage(), 409, $redirect);
} catch (PDOException $error) {
    $message = (int) ($error->errorInfo[1] ?? 0) === 1451
        ? 'Suppression impossible. Un enregistrement lié au colis existe encore.' : valimexSafeError($error);
    parcelArchiveRespond($message, 500, $redirect);
} catch (Throwable $error) {
    parcelArchiveRespond(valimexSafeError($error), 500, $redirect);
}
