<?php

const PARCEL_PROOF_MAX_BYTES = 1048576;
require_once __DIR__ . '/Upload_Security.php';

function parcelActionDate($value): ?string
{
    if (!is_string($value) || trim($value) === '') {
        return null;
    }
    $value = trim($value);
    foreach (['Y-m-d','d/m/Y'] as $format) {
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
        if ($date && $date->format($format) === $value) {
            return $date->format('Y-m-d');
        }
    }
    throw new DomainException('La date choisie est invalide.');
}

function parcelProof(): ?string
{
    $file = $_FILES['_file1'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > PARCEL_PROOF_MAX_BYTES) {
        throw new DomainException('La preuve doit faire au maximum 1 Mo.');
    }
    $extension = valimexUploadExtension($file, ['jpg', 'jpeg', 'png'], PARCEL_PROOF_MAX_BYTES);
    if ($extension === null) {
        throw new DomainException('La preuve doit être au format JPG ou PNG.');
    }
    $name = bin2hex(random_bytes(16)) . ($extension === 'png' ? '.png' : '.jpg');
    $directory = Cdn_Path_ . 'Storage/historique/';
    if ((!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory))
        || !move_uploaded_file($file['tmp_name'], $directory . $name)) {
        throw new DomainException('La preuve n’a pas pu être jointe.');
    }
    return $name;
}

function parcelOperationNote(PDO $pdo, string $note): void
{
    $pdo->prepare('SET @parcel_note = ?')->execute([$note === '' ? null : $note]);
}

function parcelPickupChange(PDO $pdo, int $id, string $input, ?string $report, string $note, string $role): void
{
    $options = [
        'Ramassé' => ['Ramassé','Ramassé'],
        'Reporté' => ['Reporté','Ramassage Reporté'],
        'Ramassage Reporté' => ['Reporté','Ramassage Reporté'],
        'Annulé' => ['Annulé','Ramassage Annulé'],
        'Ramassage Annulé' => ['Annulé','Ramassage Annulé'],
        'En Attente Ramassage' => ['En Attente Ramassage','En Attente Ramassage'],
        'Ramassage En Cour' => ['Ramassage En Cour','Ramassage En Cour'],
    ];
    if (!$id || !isset($options[$input])
        || ($role === 'courier' && in_array($input, ['En Attente Ramassage','Ramassage En Cour'], true))) {
        throw new DomainException('Statut de ramassage invalide.');
    }
    [$pickupStatus,$parcelStatus] = $options[$input];
    if ($pickupStatus === 'Reporté' && !$report) {
        throw new DomainException('Choisissez la nouvelle date de ramassage.');
    }
    $proof = null;
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM ramassage WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $pickup = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pickup || ($role === 'courier' && (int) $pickup['livreur_id'] !== (int) $_SESSION['user_id'])) {
            throw new DomainException('Ce ramassage est indisponible.');
        }
        if ($pickup['statu'] === $pickupStatus && (!$report || $report === $pickup['date_ramassage'])) {
            $pdo->commit();
            return;
        }
        if (in_array($pickup['statu'], ['Ramassé','Annulé','Ramassage Annulé'], true)) {
            throw new DomainException('Ce ramassage a déjà été terminé.');
        }
        $proof = parcelProof();
        parcelOperationNote($pdo, $note);
        $pdo->prepare('UPDATE ramassage SET statu = ?, date_ramassage = COALESCE(?, date_ramassage) WHERE id = ?')
            ->execute([$pickupStatus, $report, $id]);
        if ($pickup['type'] === 'Stock') {
            $stockStatus = $pickupStatus === 'Annulé' ? 'En Attente' : ($pickupStatus === 'Ramassé' ? 'Ramassé' : 'En Attente Ramassage');
            $pdo->prepare("UPDATE stock SET statu = ?, ramassage_id = ?
                WHERE ramassage_id = ? AND vendeur_id = ? AND statu = 'En Attente Ramassage'")
                ->execute([$stockStatus, $pickupStatus === 'Annulé' ? null : $pickup['ramassage_id'],
                    $pickup['ramassage_id'], $pickup['vendeur_id']]);
        } else {
            $pdo->prepare("UPDATE expeditions SET statut = ?, date_ramassage = IF(? = 'Ramassé', NOW(), date_ramassage)
                WHERE (bon_ramassage_id = ? OR bon_ramassage_ref = ?) AND vendeur_id = ?
                  AND status_code IN ('pickup_requested','pickup_assigned')")
                ->execute([$parcelStatus, $parcelStatus, $id, $pickup['ramassage_id'], $pickup['vendeur_id']]);
            $pdo->prepare("UPDATE colis SET statu = ? WHERE ramassage_id = ? AND vendeur_id = ?
                AND status_code IN ('pickup_requested','pickup_assigned')")
                ->execute([$parcelStatus, $pickup['ramassage_id'], $pickup['vendeur_id']]);
        }
        $pdo->prepare('INSERT INTO historique (code, vendeur_id, livreur_id, fille, statu, commentaire, action_par, date_text)
            VALUES (?,?,?,?,?,?,?,?)')->execute([$pickup['ramassage_id'], $pickup['vendeur_id'], $pickup['livreur_id'], $proof,
                $parcelStatus, $note, 'VALIMEX ' . $role . ' : ' . ($_SESSION['name'] ?? ''), date('d/m/Y H:i')]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($proof !== null) {
            unlink(Cdn_Path_ . 'Storage/historique/' . $proof);
        }
        throw $error;
    }
}
