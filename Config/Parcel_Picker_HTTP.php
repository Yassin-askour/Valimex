<?php

require_once __DIR__ . '/Parcel_Status_Picker.php';

function parcelPickerJson(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function parcelPickerRead(PDO $pdo, string $role): never
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $parcel = $id ? parcelPickerLoad($pdo, $id, $role) : null;
    if (!$parcel) parcelPickerJson(['message' => 'Ce colis est indisponible.'], 404);

    $options = parcelPickerOptions($pdo, $parcel, $role);
    $courierField = in_array('courier', $options['pickup_assigned']['fields'] ?? [], true)
        || in_array('courier', $options['picked_up']['fields'] ?? [], true);
    $hasPickupFields = $courierField || in_array('pickup', $options['pickup_requested']['fields'] ?? [], true);
    $seller = $hasPickupFields ? parcelPickerSeller($pdo, $parcel) : null;
    parcelPickerJson([
        'current' => parcelStatusView($parcel['status_code'], $parcel['statut']),
        'tracking' => $parcel['tracking_code'],
        'version' => (int) $parcel['status_version'],
        'options' => $options,
        'reasons' => isset($options['delivery_issue']) ? parcelPickerIncidentReasons($pdo) : [],
        'couriers' => $courierField ? $pdo->query("SELECT id, nom_complet FROM livreurs WHERE statut = 'Active' ORDER BY nom_complet, id")->fetchAll(PDO::FETCH_ASSOC) : [],
        'proofLimit' => PARCEL_PROOF_MAX_BYTES,
        'pickup' => $seller ? ['city' => $seller['ville_ramassage'], 'address' => $seller['adresse_complete']] : null,
    ]);
}

function parcelPickerStore(PDO $pdo, string $role, string $returnUrl): never
{
    valimexRequireFormToken($role . '-parcel-outcome');
    $json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    try {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $version = filter_input(INPUT_POST, 'status_version', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (!$id || $version === false || $version === null) throw new DomainException('Rouvrez la fenêtre de ce colis.');
        $note = valimexPostText('Commentaire');
        if (mb_strlen($note) > 2000) throw new DomainException('Le commentaire doit rester sous 2 000 caractères.');
        $status = parcelPickerApply($pdo, $role, $id, $version, valimexPostText('statut'),
            valimexPostText('incident_reason'), parcelActionDate($_POST['Reporte_Date'] ?? null), $note,
            valimexPostText('pickup_city'), valimexPostText('pickup_address'),
            (int) filter_input(INPUT_POST, 'pickup_courier', FILTER_VALIDATE_INT));
        $success = 'Statut enregistré.';
        if ($json) parcelPickerJson(['message' => $success, 'current' => $status]);
        message($success, $returnUrl, 'success');
    } catch (Throwable $error) {
        $feedback = valimexSafeError($error);
        if ($json) parcelPickerJson(['message' => $feedback], $error instanceof DomainException ? 422 : 500);
        message($feedback, $returnUrl, 'error');
    }
}
