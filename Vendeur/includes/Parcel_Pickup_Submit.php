<?php

require_once __DIR__ . '/Parcel_Pickup_Create.php';
require_once __DIR__ . '/Parcel_Pickup_View.php';

function sellerPickupSubmit(PDO $pdo, int $seller, string $name, bool $parcelRoute): never
{
    $url = Vendeur_URL_ . 'Nouvelle_Ramassage_Colis';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ' . $url . ($parcelRoute ? '' : '?type=stock'), true, 303);
        exit;
    }
    valimexRequireFormToken($parcelRoute ? 'seller-pickup' : 'seller-stock-pickup');
    $asJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    $city = valimexPostText('ville');
    $address = valimexPostText('Adresse');
    $comment = valimexPostText('Commentaire');
    $key = valimexPostText('pickup_key');
    $unified = valimexPostText('pickup_unified') === '1';
    $codes = $quantities = $references = [];
    $replayed = false;
    $success = false;
    $draftSection = $parcelRoute && valimexPostText('pickup_section') !== 'stock' ? 'parcel' : 'stock';
    try {
        $selection = $_POST['Colis_List'] ?? [];
        if (is_string($selection)) {
            $decoded = json_decode($selection, true);
            $selection = is_array($decoded) ? array_column($decoded, 'ColiId') : null;
        }
        if (!is_array($selection)) throw new DomainException('La sélection des colis est invalide.');
        foreach ($selection as $code) {
            if (!is_string($code) || $code === '' || mb_strlen($code) > 255 || str_contains($code, ',')) {
                throw new DomainException('Une référence de colis est invalide.');
            }
            $codes[$code] = $code;
        }
        $codes = array_values($codes);
        $rawQuantities = $_POST['quantity'] ?? [];
        if (!is_array($rawQuantities) || ($unified && valimexPostText('complete') !== 'yes')) {
            throw new DomainException('La sélection est incomplète. Rechargez la page et réessayez.');
        }
        foreach ($rawQuantities as $id => $quantity) {
            if ($quantity === '' || $quantity === '0') continue;
            $quantities[stockQuantity($id)] = stockQuantity($quantity);
        }
        if ($codes && (!$parcelRoute || !valimexCanRoute('seller', 'operations/Add/Ramassage_Colis', 'POST'))) valimexDenyAccess();
        if ($quantities && (!$unified || !valimexCanRoute('seller', 'operations/Add/Ramassage_Stock', 'POST'))) {
            if (!$unified && !$parcelRoute) throw new DomainException('Rechargez le formulaire de ramassage de stock avant de réessayer.');
            valimexDenyAccess();
        }
        if (!$codes && !$quantities) throw new DomainException('Sélectionnez au moins un colis ou renseignez une quantité de stock.');
        if ($unified && !preg_match('/^[a-f0-9]{32}$/D', $key)) {
            throw new DomainException('Rechargez le formulaire avant de réessayer.');
        }
        if (!$unified) $key = bin2hex(random_bytes(16));

        $pdo->beginTransaction();
        $account = sellerPickupLockAccount($pdo, $seller);
        $suffix = strtoupper($key);
        $parcelRef = 'VL-RM' . $seller . $suffix;
        $stockRef = 'VL' . $seller . $suffix . 'RM-S';
        // Both references are stable for this submission, including retries from another session.
        $stmt = $pdo->prepare("SELECT type, ramassage_id FROM ramassage WHERE vendeur_id = ?
            AND ((type = 'Colis' AND ramassage_id = ?) OR (type = 'Stock' AND ramassage_id = ?)) ORDER BY id");
        $stmt->execute([$seller, $parcelRef, $stockRef]);
        $references = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $replayed = (bool) $references;
        if (!$replayed) {
            $context = sellerPickupCreateContext($seller, $name, $account, sellerPickupCity($pdo, $city), $address, $comment);
            if ($codes) {
                sellerPickupCreateParcels($pdo, $context, $codes, $parcelRef);
                $references['Colis'] = $parcelRef;
            }
            if ($quantities) {
                sellerPickupCreateStock($pdo, $context, $quantities, $stockRef);
                $references['Stock'] = $stockRef;
            }
        }
        $pdo->commit();
        $success = true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $references = [];
        $message = valimexSafeError($error);
    }
    if ($success) {
        $parts = [];
        foreach ($references as $type => $reference) $parts[] = "$type $reference";
        $status = match (true) {
            $replayed && count($references) === 1 => 'Demande déjà enregistrée.',
            $replayed => 'Demandes déjà enregistrées.',
            count($references) > 1 => 'Deux demandes enregistrées.',
            default => 'Demande enregistrée.',
        };
        $message = $status . ' ' . implode(' · ', $parts);
    }
    if ($asJson) {
        sellerPickupJson([
            'success' => $success, 'message' => $message, 'references' => $references,
            'reference' => $references ? reset($references) : null,
            'key' => $success ? bin2hex(random_bytes(16)) : $key,
        ] + sellerPickupMarkup(sellerPickupView($pdo, $seller), $success ? [] : $codes, $success ? [] : $quantities), $success ? 200 : 422);
    }
    if (!$success) {
        $_SESSION['pickup_input'] = [
            'city' => mb_substr($city, 0, 255), 'address' => mb_substr($address, 0, 255), 'comment' => mb_substr($comment, 0, 255),
            'codes' => $codes, 'quantities' => $quantities, 'key' => $key, 'section' => $draftSection,
        ];
    }
    $_SESSION[$success ? 'success' : 'error'] = $message;
    header('Location: ' . $url . ($draftSection === 'stock' ? '?type=stock' : ''), true, 303);
    exit;
}
