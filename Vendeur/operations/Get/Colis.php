<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});
header('Content-Type: application/json');

require "../../Config/config.php";
require '../verify.php';
require __DIR__ . '/../../includes/Payment_Status.php';

try {
    function utf8ize($mixed)
{
    if (is_array($mixed)) {
        foreach ($mixed as $key => $value) {
            $mixed[$key] = utf8ize($value);
        }
    } elseif (is_string($mixed)) {
        $mixed = mb_convert_encoding($mixed, 'UTF-8', 'UTF-8');
    }

    return $mixed;
}

    // Get DataTables parameters
    $start = max(0, (int) ($_GET['start'] ?? 0));
    $length = max(1, min(500, (int) ($_GET['length'] ?? 10)));
    $draw = $_GET['draw'] ?? 1;
    $searchValue = $_GET['search']['value'] ?? '';

    // Get custom filters
    $Filter2 = $_GET['Filter2'] ?? null; // Ville du client
    $Filter3 = $_GET['Filter3'] ?? null; // statut
    $Filter4 = $_GET['Filter4'] ?? null; // Etat paiement
    $payment_demanded = $_GET['payment_demanded'] ?? 0; 
    $dateType = $_GET['dateType'] ?? null;
    $dateRange = $_GET['dateRange'] ?? null;

    // Base query (Table expeditions)
    $scope = 'WHERE vendeur_id = :vendeur_id';
    if (!is_string($Filter3) || parcelStatusCode($Filter3) !== 'import_edit') {
        $scope .= " AND status_code <> 'import_edit'";
    }
    $sql = "SELECT id, tracking_code, statut, status_code, photo, client_ville, prix, title, date_livraison,
            creation_date, last_operation_date, commentaire, client_phone, client_name, statut_paiement
            FROM expeditions $scope";
    $countSql = "SELECT COUNT(*) FROM expeditions $scope";

    // Add search conditions
    $params = [':vendeur_id' => $user_id];

    if (!empty($Filter2)) {
        $sql .= " AND client_ville = :ville";
        $countSql .= " AND client_ville = :ville";
        $params[':ville'] = $Filter2;
    }
    
    if (is_string($Filter3) && $Filter3 !== '') {
        $condition = parcelStatusFilter($Filter3, $params);
        $sql .= $condition;
        $countSql .= $condition;
    }

    if (!empty($Filter4)) {
        $sql .= " AND statut_paiement = :payment";
        $countSql .= " AND statut_paiement = :payment";
        $params[':payment'] = $Filter4;
    }

    if (empty($payment_demanded)) {
        $sql .= " AND payment_demanded = :payment_demanded";
        $countSql .= " AND payment_demanded = :payment_demanded";
        $params[':payment_demanded'] = $payment_demanded;
    }

    // Apply date range filter
    if (!empty($dateType) && !empty($dateRange)) {
        $dates = explode(' - ', $dateRange);
        if (count($dates) === 2) {
            $startDate = date('Y-m-d 00:00:00', strtotime(trim($dates[0])));
            $endDate = date('Y-m-d 23:59:59', strtotime(trim($dates[1])));

            if ($dateType === "Date de Livraison" || $dateType === "Date de livraison") {
                $sql .= " AND date_livraison BETWEEN :startDate AND :endDate";
                $countSql .= " AND date_livraison BETWEEN :startDate AND :endDate";
            } elseif ($dateType === "Date de Création" || $dateType === "Date de création") {
                $sql .= " AND creation_date BETWEEN :startDate AND :endDate";
                $countSql .= " AND creation_date BETWEEN :startDate AND :endDate";
            } elseif ($dateType === "Dernière Action" || $dateType === "Dernière mise à jour") {
                $sql .= " AND last_operation_date BETWEEN :startDate AND :endDate";
                $countSql .= " AND last_operation_date BETWEEN :startDate AND :endDate";
            }

            $params[':startDate'] = $startDate;
            $params[':endDate'] = $endDate;
        }
    }

    // Apply global search
    if (!empty($searchValue)) {
        $sql .= " AND (tracking_code LIKE :search OR client_name LIKE :search OR client_phone LIKE :search OR title LIKE :search)";
        $countSql .= " AND (tracking_code LIKE :search OR client_name LIKE :search OR client_phone LIKE :search OR title LIKE :search)";
        $params[':search'] = "%$searchValue%";
    }

    $orderColumnIndex = $_GET['order'][0]['column'] ?? null;
    $orderDirection = $_GET['order'][0]['dir'] ?? 'asc';

    $columnsMap = [
        0 => 'id',              // checkbox
        1 => 'title',           // Produit
        2 => 'tracking_code',   // Code
        3 => 'client_ville',    // Ville
        4 => 'status_code',     // Statut
        5 => 'statut_paiement', // Etat Paiement
        6 => 'client_name',     // Nom
        7 => 'client_phone',    // Téléphone
        8 => 'commentaire',     // Note
        9 => 'last_operation_date', // Dernière action
    ];

    // Apply sorting if column index is valid
    if ($orderColumnIndex !== null && isset($columnsMap[$orderColumnIndex])) {
        $orderColumn = $columnsMap[$orderColumnIndex];
        $direction = $orderDirection === 'desc' ? 'DESC' : 'ASC';
        $sql .= " ORDER BY $orderColumn $direction";
        if ($orderColumn !== 'id') {
            $sql .= ", id $direction";
        }
    } else {
        $sql .= " ORDER BY last_operation_date DESC, id DESC";
    }

    // Add pagination
    $sql .= " LIMIT :start, :length";

    // Get filtered data
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => &$val) {
        $stmt->bindParam($key, $val);
    }
    $stmt->bindParam(':start', $start, PDO::PARAM_INT);
    $stmt->bindParam(':length', $length, PDO::PARAM_INT);
    $stmt->execute();
    $Expeditions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get total records count
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => &$val) {
        if ($key !== ':start' && $key !== ':length') {
            $countStmt->bindParam($key, $val);
        }
    }
    $countStmt->execute();
    $totalRecords = $countStmt->fetchColumn();

    $filteredRecords = $totalRecords;

    // Prepare data for DataTables
    $data = [];
    $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    foreach ($Expeditions as $Expedition) {
        $title = (string) $Expedition['title'];
        $comment = (string) $Expedition['commentaire'];
        $photo = basename((string) $Expedition['photo']);
        $photoUrl = Cdn_URL_ . ($photo === '' || $photo === 'product.png'
            ? 'assets/img/avatars/product.png'
            : 'doc/Articles/' . rawurlencode($photo));
        $dropdownItems = "";
        if ($Expedition["statut"] == "Brouillon") {
            $dropdownItems .= '<a class="dropdown-item waves-effect" href="javascript:void(0);" onclick="Coli_Enregistree(\'' . $Expedition['tracking_code'] . '\')">Enregistrée</a>';
        }
        if ($Expedition["statut"] == "Brouillon" || $Expedition["statut"] == "En Attente Ramassage" || $Expedition["statut"] == "En Attente") {
            $dropdownItems .= '<a class="dropdown-item waves-effect" href="Modifier_Colis?id=' . $Expedition['tracking_code'] . '">Modifier</a>';
        }
        if ($Expedition["statut"] == "Retour Entrepot") {
            $dropdownItems .= '<a class="dropdown-item waves-effect" href="javascript:void(0)" onclick="Statu_Retour(\'' . $Expedition['tracking_code'] . '\', \'Demande Retour\')">Demande Retour</a>';
            $dropdownItems .= '<a href="javascript:void(0)" class="dropdown-item Relancer" data-id="' . $Expedition['tracking_code'] . '" data-bs-toggle="modal" data-bs-target="#Relancer">Relancer</a>';
        }
        if ($Expedition["statut"] == "Demande Retour") {
            $dropdownItems .= '<a class="dropdown-item waves-effect" href="javascript:void(0)" onclick="Statu_Retour(\'' . $Expedition['tracking_code'] . '\', \'Retourné\')">Retourné</a>';
        }
        
        $data[] = [
            $Expedition["photo"] ? '
                <div class="d-flex justify-content-start align-items-center text-nowrap">
                    <div class="avatar-wrapper">
                        <div class="avatar avatar-sm me-3">
                            <img src="' . $escape($photoUrl) . '" alt="" class="rounded-2">
                        </div>
                    </div>
                    <div class="d-flex flex-column">
                        <h6 class="text-heading mb-0">' . $escape(mb_strimwidth($title, 0, 23, '…', 'UTF-8')) . '</h6>
                        <small class="text-muted">Prix : <b>' . $escape($Expedition["prix"]) . ' DH</b></small>
                    </div>
                </div>' : '',
            htmlspecialchars($Expedition["tracking_code"]),
            $escape($Expedition["client_ville"]),
            parcelStatusBadge($Expedition['status_code'], $Expedition['statut']),
            sellerPaymentBadge($Expedition['statut_paiement']),
            $escape($Expedition["client_name"]),
            '<span class="badge bg-label-primary btn dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                <i class="ti ti-phone pe-2"></i>' . $escape($Expedition["client_phone"]) . '
            </span>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="tel:' . $escape($Expedition["client_phone"]) . '"><i class="ti ti-phone"></i> Appeler</a></li>
                <li><a class="dropdown-item" href="https://wa.me/' . $escape($Expedition["client_phone"]) . '"><i class="ti ti-brand-whatsapp"></i> WhatsApp</a></li>
            </ul>',
            $escape(mb_strimwidth($comment, 0, 23, '…', 'UTF-8')),
            (new DateTime($Expedition['last_operation_date']))->format('d/m/Y H:i'),
            '<div class="d-flex align-items-center">
                <a href="javascript:void(0);" class="btn-historique btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" data-bs-toggle="modal" data-bs-target="#editUser2" title="Activité d\'expédition" data-id="' . $Expedition['tracking_code'] . '"><i class="ti ti-eye ti-md"></i></a>
                <div class="dropdown">
                    <button class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ti ti-printer ti-md"></i></button>
                    <div class="dropdown-menu">
                        <a class="dropdown-item" href="' . parcelText(valimexSellerLabelUrl('Etiquette_A4', ['id' => $Expedition['tracking_code']])) . '" target="_blank">Étiquettes A4</a>
                        <a class="dropdown-item" href="' . parcelText(valimexSellerLabelUrl('Etiquette_10cm', ['id' => $Expedition['tracking_code']])) . '" target="_blank">Étiquettes 10cm * 7cm</a>
                        <a class="dropdown-item" href="' . parcelText(valimexSellerLabelUrl('Etiquette_Carre', ['id' => $Expedition['tracking_code']])) . '" target="_blank">Étiquettes 10cm * 10cm</a>
                    </div>
                </div>
                <div class="dropdown">
                    <button class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical ti-md"></i></button>
                    <div class="dropdown-menu">
                        ' . $dropdownItems . '
                        <a href="javascript:void(0)" class="dropdown-item Ajouter_Commentaire" data-id="' . htmlspecialchars($Expedition['tracking_code']) . '" data-bs-toggle="modal" data-bs-target="#Ajouter_Commentaire">Ajouter Un Commentaire</a>
                        <a class="dropdown-item" href="Detail_Commande?id=' . htmlspecialchars($Expedition['tracking_code']) . '">Détails</a>
                    </div>
                </div>
            </div>',
            '<span class="d-none">' . ($Expedition["date_livraison"] ?? '') . '</span>',
            '<span class="d-none">' . ($Expedition["creation_date"] ?? '') . '</span>',
            '<span class="d-none">' . ($Expedition["last_operation_date"] ?? '') . '</span>',
        ];
    }
    $data = utf8ize($data);

    echo json_encode([
        "draw" => intval($draw),
        "recordsTotal" => $totalRecords,
        "recordsFiltered" => $filteredRecords,
        "data" => $data
    ]);
} catch (Exception $e) {
    echo json_encode([
        "draw" => intval($draw ?? 0),
        "recordsTotal" => 0,
        "recordsFiltered" => 0,
        "data" => [],
        "error" => valimexSafeError($e)
    ]);
}
?>
