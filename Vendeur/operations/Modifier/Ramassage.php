<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../includes/Parcel_Pickup_Management.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (valimexVendorViewing() || !valimexCanRoute('seller', SELLER_PICKUP_MANAGE_ROUTE, 'POST')) valimexDenyAccess();
valimexRequireFormToken(SELLER_PICKUP_MANAGE_TOKEN);

$reference = valimexPostText('reference');
$action = valimexPostText('action');
$view = ['delete' => 'supprimer', 'edit' => 'modifier', 'restore' => 'restaurer'][$action] ?? 'modifier';
$params = [];
foreach (['q', 'statu', 'du', 'au', 'tri', 'page'] as $key) {
    $value = valimexPostText($key);
    if ($value !== '' && mb_strlen($value) <= 255) $params[$key] = $value;
}
try {
    if (!in_array($action, ['edit', 'delete', 'restore'], true) || valimexPostText('form_complete') !== 'yes') {
        throw new DomainException('Le formulaire est incomplet. Ouvrez de nouveau la demande et réessayez.');
    }
    if ($action === 'restore') {
        sellerPickupRestore($pdo, (int) $user_id, $nom_store, $reference);
        if (($params['statu'] ?? '') === 'deleted') unset($params['statu'], $params['page']);
    } else {
        sellerPickupManage($pdo, (int) $user_id, $nom_store, $reference, $action);
    }
    $_SESSION['seller_pickup_list_flash'] = ['success', match ($action) {
        'delete' => 'Demande supprimée. Les statuts d’origine ont été restaurés et l’opération figure dans le suivi.',
        'restore' => 'Demande restaurée. Les éléments sont de nouveau réservés au ramassage.',
        default => 'Demande modifiée. Les changements ont été enregistrés dans le suivi.',
    }];
} catch (Throwable $error) {
    $_SESSION['seller_pickup_list_flash'] = ['error', valimexSafeError($error)];
    if ($reference !== '' && mb_strlen($reference) <= 255) $params[$view] = $reference;
}
$query = $params ? '?' . http_build_query($params) : '';
header('Location: ' . Vendeur_URL_ . 'List_Ramassage' . $query . (isset($params[$view]) ? '#demande-ramassage' : ''), true, 303);
