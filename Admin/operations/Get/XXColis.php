<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json');

require "../../Config/config.php";
require '../verify.php';

try {
    $params = [];
    // Get DataTables parameters
    $start = $_GET['start'] ?? 0;
    $length = $_GET['length'] ?? 10;
    $draw = $_GET['draw'] ?? 1;
    $searchValue = $_GET['search']['value'] ?? '';
    
    // Get custom filters
    $Filter1 = $_GET['Filter1'] ?? null;


    // Base query
    $sql = "SELECT * FROM active_legacy_parcels WHERE payment = 'Non Payé' AND status_code = 'delivered'";
    $countSql = "SELECT COUNT(*) FROM active_legacy_parcels WHERE payment = 'Non Payé' AND status_code = 'delivered'";
    
    // Apply column filters
    if (!empty($Filter1)) {
        $sql .= " AND vendeur_id = :vendeur_id";
        $countSql .= " AND vendeur_id = :vendeur_id";
        $params[':vendeur_id'] = $Filter1;
    }
    
    
    // Apply global search
    if (!empty($searchValue)) {
        $sql .= " AND (colis_id LIKE :search OR client_name LIKE :search OR client_phone LIKE :search OR title LIKE :search)";
        $countSql .= " AND (colis_id LIKE :search OR client_name LIKE :search OR client_phone LIKE :search OR title LIKE :search)";
        $params[':search'] = "%$searchValue%";
    }
    
    // Add sorting and pagination
    $sql .= " ORDER BY id DESC LIMIT :start, :length";
    
    // Get filtered data
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => &$val) {
        $stmt->bindParam($key, $val);
    }
    $stmt->bindParam(':start', $start, PDO::PARAM_INT);
    $stmt->bindParam(':length', $length, PDO::PARAM_INT);
    $stmt->execute();
    $Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total records count
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => &$val) {
        if ($key !== ':start' && $key !== ':length') {
            $countStmt->bindParam($key, $val);
        }
    }
    $countStmt->execute();
    $totalRecords = $countStmt->fetchColumn();
    
    // Get filtered records count (same as total for server-side processing)
    $filteredRecords = $totalRecords;
    
    // Prepare data for DataTables
    $dropdownItems = "";
    $data = [];
    foreach ($Colis as $Coli) {
        $data[] = [
            $Coli["photo"] ? '
                <div class="d-flex justify-content-start align-items-center text-nowrap">
                    <div class="avatar-wrapper">
                        <div class="avatar avatar-sm me-3">
                            <img src="<?= Vendeur_URL_ ?>doc/Articles/' . $Coli["photo"] . '" alt="' . $Coli["title"] . '" class="rounded-2">
                        </div>
                    </div>
                    <div class="d-flex flex-column">
                        <h6 class="text-heading mb-0">' . (strlen($Coli["title"]) > 20 ? substr($Coli["title"], 0, 20) . '...' : $Coli["title"]) . '</h6>
                        <small>Prix: ' . $Coli["prix"] . ' Dh</small>
                    </div>
                </div>' : '',
            $Coli["colis_id"],
            parcelStatusBadge($Coli['status_code'], $Coli['statu']),
            '<span class="badge bg-label-' . $classList[$Coli["payment"]] . '">' . $Coli["payment"] . '</span>',
            $Coli["client_name"],
            '<span class="badge bg-label-primary btn dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                <i class="ti ti-phone pe-2"></i>' . $Coli["client_phone"] . '
            </span>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="tel:' . $Coli["client_phone"] . '"><i class="ti ti-phone"></i> Appeler</a></li>
                <li><a class="dropdown-item" href="https://wa.me/' . $Coli["client_phone"] . '"><i class="ti ti-brand-whatsapp"></i> WhatsApp</a></li>
            </ul>',
            strlen($Coli["commentaire"]) > 20 ? substr($Coli["commentaire"], 0, 20) . '...' : $Coli["commentaire"],
            (new DateTime($Coli['last_operation_date']))->format('d/m/Y H:i'),
            '<div class="d-flex align-items-center">
                <a href="javascript:void(0);" class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" data-bs-toggle="modal" data-bs-target="#editUser2" title="Activité d\'expédition" data-bs-original-title="Activité d\'expédition" data-id="' . $Coli['colis_id'] . '"><i class="ti ti-eye ti-md"></i></a>
                <div class="dropdown">
                    <button class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical ti-md"></i></button>
                    <div class="dropdown-menu">
                        '.$dropdownItems.'
                        <a class="dropdown-item" href="Detail_Commande?id=' . $Coli['colis_id'] . '">Détails</a>
                        <a class="dropdown-item" href="../PDF/Etiquette_A4?id=' . $Coli["colis_id"] . '" target="_blank">Étiquettes A4</a>
                        <a class="dropdown-item" href="../PDF/Etiquette_10cm?id=' . $Coli["colis_id"] . '" target="_blank">Étiquettes 10cm * 7cm</a>
                        <a class="dropdown-item" href="../PDF/Etiquette_Carre?id=' . $Coli["colis_id"] . '" target="_blank">Étiquettes 10cm * 10cm</a>
                    </div>
                </div>
            </div>',
            '<span class="d-none">' . ($Coli["date_livraison"] ?? '') . '</span>',
            '<span class="d-none">' . ($Coli["creation_date"] ?? '') . '</span>',
            '<span class="d-none">' . ($Coli["last_operation_date"] ?? '') . '</span>',
        ];
    }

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