<?php
require "../../Config/config.php";
require '../verify.php';

// 2. Récupérer les paramètres AJAX de DataTables
$draw = $_POST['draw'] ?? 1;
$start = max(0, (int) ($_POST['start'] ?? 0));
$length = max(1, min(500, (int) ($_POST['length'] ?? 10)));
$searchValue = $_POST['search']['value'] ?? '';

// 3. Préparer la requête de base
$sqlBase = "FROM expeditions";
$where = " WHERE 1=1";
$params = [];

// --- 1. APPLIQUER LES FILTRES AVANCÉS ---
if (!empty($_POST['f_client_id'])) { $where .= " AND vendeur_id = ?"; $params[] = $_POST['f_client_id']; }
if (!empty($_POST['f_livreur_id'])) { $where .= " AND livreur_id = ?"; $params[] = $_POST['f_livreur_id']; }
if (($_POST['f_zone_id'] ?? '') === 'unassigned') { $where .= ' AND COALESCE(zone_livraison_id, 0) = 0'; }
elseif (!empty($_POST['f_zone_id'])) { $where .= " AND zone_livraison_id = ?"; $params[] = $_POST['f_zone_id']; }
if (!empty($_POST['f_ville'])) {
    $where .= " AND (ville_livraison_id = ? OR (COALESCE(ville_livraison_id, 0) = 0 AND EXISTS (
        SELECT 1 FROM villes v WHERE v.id = ? AND v.name = expeditions.client_ville
            AND (expeditions.zone_livraison_id = v.zones_id OR EXISTS (
                SELECT 1 FROM delivery_zone_cities d WHERE d.ville_id = v.id AND d.zone_id = expeditions.zone_livraison_id
            ) OR (COALESCE(expeditions.zone_livraison_id, 0) = 0
                AND (SELECT COUNT(*) FROM villes named WHERE named.name = v.name) = 1))
    )))";
    $params[] = (int) $_POST['f_ville'];
    $params[] = (int) $_POST['f_ville'];
}
if (!empty($_POST['f_hub_id'])) { $where .= " AND hub_id = ?"; $params[] = $_POST['f_hub_id']; }
if (!empty($_POST['f_etat'])) { $where .= " AND statut_paiement = ?"; $params[] = $_POST['f_etat']; }
if (is_string($_POST['f_statut'] ?? null) && $_POST['f_statut'] !== '') {
    $statusParams = [];
    $where .= preg_replace('/:\w+/', '?', parcelStatusFilter($_POST['f_statut'], $statusParams));
    array_push($params, ...array_values($statusParams));
}
if (!empty($_POST['f_nature'])) { $where .= " AND nature_colis = ?"; $params[] = $_POST['f_nature']; }
if (!empty($_POST['f_rec_statut'])) { $where .= " AND statut_reclamation = ?"; $params[] = $_POST['f_rec_statut']; }
if (!empty($_POST['f_rec_type'])) { $where .= " AND type_reclamation LIKE ?"; $params[] = "%".$_POST['f_rec_type']."%"; }

// Gestion de la Date (Range Picker)
if (!empty($_POST['f_date_range']) && !empty($_POST['f_date_type'])) {
    $dates = explode(" to ", $_POST['f_date_range']); // Flatpickr kaytiri 'to' f mode range
    if(count($dates) == 2) {
        $valid_dates = ['last_operation_date', 'creation_date', 'date_livraison', 'date_ramassage', 'date_expedition', 'date_reception'];
        $dateType = $_POST['f_date_type'];
        
        // Protection SQL Injection (Security First)
        if(in_array($dateType, $valid_dates)) {
            $where .= " AND $dateType BETWEEN ? AND ?";
            $params[] = trim($dates[0]) . " 00:00:00";
            $params[] = trim($dates[1]) . " 23:59:59";
        }
    }
}

// --- 2. RECHERCHE GLOBALE (Barre de recherche datatables) ---
$searchValue = $_POST['search']['value'] ?? '';
if (!empty($searchValue)) {
    $where .= " AND (tracking_code LIKE ? OR client_name LIKE ? OR client_phone LIKE ?)";
    $searchWildcard = "%$searchValue%";
    array_push($params, $searchWildcard, $searchWildcard, $searchWildcard);
}

// 5. Calculer le nombre total des records (Sans filtre)
$totalRecords = $pdo->query("SELECT COUNT(id) FROM expeditions")->fetchColumn();

// 6. Calculer le nombre des records (Avec filtre de recherche)
$stmtCount = $pdo->prepare("SELECT COUNT(id) " . $sqlBase . $where);
$stmtCount->execute($params);
$totalFiltered = $stmtCount->fetchColumn();

// 7. Trier et Paginater (LIMIT / OFFSET)
$sqlData = "SELECT id, tracking_code, title, prix, photo, client_name, client_phone, client_ville, client_quartier, commentaire, vendeur_name, statut, status_code, last_operation_date, date_livraison, livreur_name " . $sqlBase . $where . " ORDER BY last_operation_date DESC, id DESC LIMIT $start, $length";

$stmtData = $pdo->prepare($sqlData);
$stmtData->execute($params);
$colisList = $stmtData->fetchAll(PDO::FETCH_ASSOC);

// 8. Construire les données en format JSON pour DataTables
$data = [];
foreach ($colisList as $Coli) {
    // Troncature du titre à 25 caractères max
    $fullTitle = htmlspecialchars($Coli["title"]);
    $shortTitle = mb_strlen($Coli["title"]) > 25 
        ? mb_substr($Coli["title"], 0, 25) . '...' 
        : $Coli["title"];
    $shortTitle = htmlspecialchars($shortTitle);
    
    // --- Colonne Produit ---
    $produitHTML = '
        <div class="admin-parcel-product">
            <div class="avatar-wrapper">
                <div class="avatar avatar-sm">
                    <img src="'.Cdn_URL_.'doc/Articles/'.htmlspecialchars($Coli["photo"]).'" alt="'.htmlspecialchars($Coli["title"]).'" class="rounded-2">
                </div>
            </div>
            <div class="d-flex flex-column">
                <h6 class="text-heading mb-0" title="'.$fullTitle.'">'.$shortTitle.'</h6>
                <small>Prix : '.(int)$Coli["prix"].' Dh</small>
                <small>Vendeur : ' . parcelText($Coli["vendeur_name"]) . '</small>
            </div>
        </div>';

    $state = parcelStatusView($Coli['status_code'], $Coli['statut']);
    $statusIcon = match ($state['code']) {
        'delivered' => 'ti-circle-check',
        'cancelled', 'refused' => 'ti-circle-x',
        'in_transit', 'out_for_delivery' => 'ti-truck-delivery',
        'pickup_requested', 'postponed', 'delivery_issue' => 'ti-clock',
        default => 'ti-package',
    };
    $scheduledDate = $state['code'] === 'postponed' && $Coli['date_livraison']
        ? '<small class="d-block">' . parcelText(date('d/m/Y', strtotime($Coli['date_livraison']))) . '</small>' : '';
    $statutHTML = '<button type="button" class="badge btn" data-parcel-status="' . parcelText($state['code'])
        . '" data-parcel-id="' . (int) $Coli['id'] . '" data-bs-target="#change__statu" data-bs-toggle="modal" style="'
        . parcelText($state['style']) . '"><i class="ti ' . $statusIcon . '" aria-hidden="true"></i><span>'
        . parcelText($state['label']) . $scheduledDate . '</span></button>';
    // --- Colonne Destinataire ---
    $waText = "السلام عليكم، معكم الموصِّل بخصوص طلبكم. يُرجى تزويدنا بموقعكم المباشر لتسهيل وتسريع عملية التوصيل. شكراً لتعاونكم.";
    $destinataireHTML = '
        <div class="admin-parcel-recipient dropdown">
            <b>'.htmlspecialchars($Coli['client_name']).'</b>
            <button type="button" class="btn admin-parcel-contact dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="ti ti-phone" aria-hidden="true"></i>'.htmlspecialchars($Coli["client_phone"]).'
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item d-flex align-items-center" href="tel:'.htmlspecialchars($Coli["client_phone"]).'"><i class="ti ti-phone scaleX-n1-rtl"></i> Appeler</a></li>
                <li><a class="dropdown-item d-flex align-items-center" href="https://wa.me/212'.rawurlencode(ltrim($Coli['client_phone'], '0')).'?text='.urlencode($waText).'">WhatsApp</a></li>
            </ul>
        </div>';

    // --- Colonne Action ---
    $actionHTML = '
        <div class="admin-parcel-row-actions">
            <button type="button" class="btn btn-icon" data-bs-toggle="modal" data-bs-target="#editUser2" aria-label="Activité d’expédition" data-admin-tooltip onclick="loadHistorique(\''.parcelText(addslashes($Coli['tracking_code'])).'\')">
                <i class="ti ti-history" aria-hidden="true"></i>
            </button>
            <div class="dropdown">
                <button type="button" class="btn btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Imprimer une étiquette" data-admin-tooltip><i class="ti ti-printer" aria-hidden="true"></i></button>
                <div class="dropdown-menu">
                    <a class="dropdown-item" href="' . Cdn_URL_ . 'PDF/Etiquette_Carre?id='.htmlspecialchars($Coli['tracking_code']).'" target="_blank">Carre</a>
                    <a class="dropdown-item" href="' . Cdn_URL_ . 'PDF/Etiquette_A4?id='.htmlspecialchars($Coli['tracking_code']).'" target="_blank">A4</a>
                    <a class="dropdown-item" href="' . Cdn_URL_ . 'PDF/Etiquette_10cm?id='.htmlspecialchars($Coli['tracking_code']).'" target="_blank">10cm</a>
                </div>
            </div>
            <div class="dropdown">
                <button type="button" class="btn btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Afficher les actions" data-admin-tooltip><i class="ti ti-dots-vertical" aria-hidden="true"></i></button>
                <div class="dropdown-menu">
                    <a class="dropdown-item" href="Modifier_Colis?id='.htmlspecialchars($Coli['tracking_code']).'">Modifier</a>
                    <a class="dropdown-item" href="Colis_Info?id='.htmlspecialchars($Coli['tracking_code']).'" target="_blank">Détails</a>
                    <a class="dropdown-item text-danger" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#Archive_Colis" onclick="updateModal(\''.addslashes($Coli['tracking_code']).'\')">Archive</a>
                </div>
            </div>
        </div>';

    // Insérer dans la ligne
    $data[] = [
        "produit" => $produitHTML,
        "livreur" => !empty($Coli['livreur_name']) ? htmlspecialchars($Coli['livreur_name']) : 'Entrepôt',
        "code" => htmlspecialchars($Coli['tracking_code']),
        "ville" => htmlspecialchars($Coli['client_ville']),
        "quartier" => htmlspecialchars($Coli['client_quartier']),
        "statut" => $statutHTML,
        "destinataire" => $destinataireHTML,
        "note" => htmlspecialchars($Coli['commentaire']),
        "date" => (new DateTime($Coli['last_operation_date']))->format('d/m/Y H:i'),
        "action" => $actionHTML
    ];
}

// 9. Renvoyer la réponse à DataTables
echo json_encode([
    "draw" => intval($draw),
    "recordsTotal" => intval($totalRecords),
    "recordsFiltered" => intval($totalFiltered),
    "data" => $data
]);
exit;
?>
