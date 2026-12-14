<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json');

require "../../Config/config.php";
require '../verify.php';

try {
    // Get DataTables parameters
    $start = $_GET['start'] ?? 0;
    $length = $_GET['length'] ?? 10;
    $draw = $_GET['draw'] ?? 1;
    $searchValue = $_GET['search']['value'] ?? '';
    
    // Get custom filters
    $Filter1 = $_GET['Filter1'] ?? null; // Ville du client
    $Filter2 = $_GET['Filter2'] ?? null; // Zone du client
    $Filter3 = $_GET['Filter3'] ?? null; // statu
    $Filter4 = $_GET['Filter4'] ?? null; // Etat
    $dateType = $_GET['dateType'] ?? null;
    $dateRange = $_GET['dateRange'] ?? null;

    // Base query
    $sql = "SELECT * FROM factures WHERE 1 = 1";
    $countSql = "SELECT COUNT(*) FROM factures WHERE 1 = 1";
    
    // Add search conditions
    $params = [];
    
    // Apply column filters
    if (!empty($Filter1)) {
        $sql .= " AND client_region = :region";
        $countSql .= " AND client_region = :region";
        $params[':region'] = $Filter1;
    }
    
    if (!empty($Filter2)) {
        $sql .= " AND client_ville = :ville";
        $countSql .= " AND client_ville = :ville";
        $params[':ville'] = $Filter2;
    }
    
    if (!empty($Filter3)) {
        $sql .= " AND statu = :statu";
        $countSql .= " AND statu = :statu";
        $params[':statu'] = $Filter3;
    }
    
    if (!empty($Filter4)) {
        $sql .= " AND payment = :payment";
        $countSql .= " AND payment = :payment";
        $params[':payment'] = $Filter4;
    }
    
    // Apply date range filter
    if (!empty($dateType) && !empty($dateRange)) {
        $dates = explode(' - ', $dateRange);
        if (count($dates) === 2) {
            $startDate = date('Y-m-d', strtotime($dates[0]));
            $endDate = date('Y-m-d', strtotime($dates[1]));
            
            if ($dateType === "Date de Livraison") {
                $sql .= " AND date_livraison BETWEEN :startDate AND :endDate";
                $countSql .= " AND date_livraison BETWEEN :startDate AND :endDate";
            } elseif ($dateType === "Date de Création") {
                $sql .= " AND creation_date BETWEEN :startDate AND :endDate";
                $countSql .= " AND creation_date BETWEEN :startDate AND :endDate";
            } elseif ($dateType === "Dernière Action") {
                $sql .= " AND last_operation_date BETWEEN :startDate AND :endDate";
                $countSql .= " AND last_operation_date BETWEEN :startDate AND :endDate";
            }
            
            $params[':startDate'] = $startDate;
            $params[':endDate'] = $endDate;
        }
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
        if ($Coli["statu"] == "Brouillon") {
            $dropdownItems .= '<a class="dropdown-item waves-effect" href="javascript:void(0);" onclick="Coli_Enregistree(\'' . $Coli['colis_id'] . '\')"></i>Enregistrée</a>';
        }
        if ($Coli["statu"] == "Brouillon" || $Coli["statu"] == "En Attente Ramassage" || $Coli["statu"] == "En Attente") {
            $dropdownItems .= '<a class="dropdown-item waves-effect" href="Modifier_Colis?id=' . $Coli['colis_id'] . '">Modifier Colis</a>';
        }
        if ($Coli["statu"] == "Retour Entrepot") {
            $dropdownItems .= '<a class="dropdown-item waves-effect" href="javascript:void(0)" onclick="Statu_Retour(\'' . $Coli['colis_id'] . '\', \'Demande Retour\')">Demande Retour</a>';
            $dropdownItems .= '<a href="javascript:void(0)" class="dropdown-item Relancer" data-id="' . $Coli['colis_id'] . '" data-bs-toggle="modal" data-bs-target="#Relancer">Relancer</a>';

        }
        if ($Coli["statu"] == "Demande Retour") {
            $dropdownItems .= '<a class="dropdown-item waves-effect" href="javascript:void(0)" onclick="Statu_Retour(\'' . $Coli['colis_id'] . '\', \'Retourné\')">Retourné</a>';
        }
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
            $Coli["client_region"],
            $Coli["client_ville"],
            '<span class="badge bg-label-' . $classList[$Coli["statu"]] . ' btn change-statu" 
                data-statu="' . $Coli['statu'] . '" 
                data-bs-target="#change__statu" 
                data-bs-toggle="modal" 
                data-id="' . $Coli['id'] . '">' . $Coli["statu"] . '</span>',
            '<span class="badge bg-label-' . $classList[$Coli["payment"]] . '">' . $Coli["payment"] . '</span>',
            $Coli["client_name"],
            $Coli["prix"] . " Dh",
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
                        <a href="javascript:void(0)" class="dropdown-item Ajouter_Commentaire" data-id="' . $Coli['colis_id'] . '" data-bs-toggle="modal" data-bs-target="#Ajouter_Commentaire">Ajouter Un Commentaire</a>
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