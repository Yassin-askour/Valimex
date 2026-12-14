<?php
require "../../Config/config.php";
require '../verify.php';

// Les parametres DataTables
$draw = (int) ($_POST['draw'] ?? 1);
$row = max(0, (int) ($_POST['start'] ?? 0));
$rowperpage = max(1, min(100, (int) ($_POST['length'] ?? 10))); // Ch7al mn ligne f la page
$columnIndex = (int) ($_POST['order'][0]['column'] ?? 0); 
$columnName = $_POST['columns'][$columnIndex]['data'] ?? ''; // Smit lcolonne d tri
$columnSortOrder = ($_POST['order'][0]['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC'; // asc wla desc
$searchValue = $_POST['search']['value'] ?? ''; // Recherche rapide

// Custom Filtres
$filter_createur = $_POST['createur'] ?? '';
$filter_enregistreur = $_POST['enregistreur'] ?? '';
$filter_date_type = ($_POST['date_type'] ?? '') === 'date_enregistrement' ? 'date_enregistrement' : 'date_creation'; // 'date_creation' ou 'date_enregistrement'
$filter_date = $_POST['date'] ?? '';
$filter_statut = $_POST['statut'] ?? '';

// Array d les conditions
$scope = 'b.deleted_at IS NULL AND b.hub_id = (SELECT hub_id FROM livreurs WHERE id = :courier)';
$searchQuery = $scope;
$params = [':courier' => $user_id];

// Recherche par Reference
if($searchValue != ''){
    $searchQuery .= " and (b.reference LIKE :search) ";
    $params[':search'] = "%".$searchValue."%";
}

// Filtres
if($filter_createur != ''){
    $searchQuery .= " and b.created_by = :createur ";
    $params[':createur'] = $filter_createur;
}
if($filter_enregistreur != ''){
    $searchQuery .= " and b.registered_by = :enregistreur ";
    $params[':enregistreur'] = $filter_enregistreur;
}
if($filter_statut != ''){
    $searchQuery .= " and b.statut = :statut ";
    $params[':statut'] = $filter_statut;
}
if($filter_date != ''){
    // Kanjibo gha l youm (knhydo lwa9t)
    $searchQuery .= " and DATE(b.$filter_date_type) = :f_date ";
    $params[':f_date'] = $filter_date;
}

// Ch7al mn record kayn Total (Bla filtre)
$stmt = $pdo->prepare("SELECT COUNT(*) AS allcount FROM bons_reception b WHERE " . $scope);
$stmt->execute([':courier' => $user_id]);
$records = $stmt->fetch();
$totalRecords = $records['allcount'];

// Ch7al mn record kayn (B les filtres)
$stmt = $pdo->prepare("SELECT COUNT(*) AS allcount FROM bons_reception b WHERE " . $searchQuery);
$stmt->execute($params);
$records = $stmt->fetch();
$totalRecordwithFilter = $records['allcount'];

// Query li ghatjib les donnees m3a JOIN w tri w LIMIT (La magie dyal rapidité)
// Bdlna $columnName 3la hssab bdna smyat fl javascript
$orderBy = "b.id DESC"; // Default
if($columnName == 'reference') $orderBy = "b.reference ".$columnSortOrder;
if($columnName == 'hub_nom') $orderBy = "h.nom ".$columnSortOrder;
if($columnName == 'creation_info') $orderBy = "b.date_creation ".$columnSortOrder;
if($columnName == 'enregistrement_info') $orderBy = "b.date_enregistrement ".$columnSortOrder;
if($columnName == 'statut') $orderBy = "b.statut ".$columnSortOrder;

$empQuery = "SELECT b.*, h.nom AS hub_nom, COALESCE(u1.name, r1.nom_complet) AS createur_nom, COALESCE(u2.name, r2.nom_complet) AS enregistreur_nom 
             FROM bons_reception b 
             LEFT JOIN hubs h ON b.hub_id = h.id 
             LEFT JOIN users u1 ON b.created_by = u1.id 
             LEFT JOIN users u2 ON b.registered_by = u2.id
             LEFT JOIN livreurs r1 ON b.created_by_courier = r1.id
             LEFT JOIN livreurs r2 ON b.registered_by_courier = r2.id 
             WHERE " . $searchQuery . " 
             ORDER BY " . $orderBy . " 
             LIMIT " . $row . "," . $rowperpage;

$stmt = $pdo->prepare($empQuery);
$stmt->execute($params);
$empRecords = $stmt->fetchAll();

$data = array();

foreach ($empRecords as $row) {
    
    // 1. Column Creation (Date + Smiya f blasa w7da)
    $date_c = date('Y-m-d H:i', strtotime($row['date_creation']));
    $nom_c = htmlspecialchars($row['createur_nom'] ?? 'Inconnu');
    $creation_html = "<div><span class='fw-bold text-dark'>{$date_c}</span><br><small class='text-muted'><i class='ti ti-user ti-xs'></i> {$nom_c}</small></div>";

    // 2. Column Enregistrement (Date + Smiya f blasa w7da)
    if(!empty($row['date_enregistrement'])){
        $date_e = date('Y-m-d H:i', strtotime($row['date_enregistrement']));
        $nom_e = htmlspecialchars($row['enregistreur_nom'] ?? 'Inconnu');
        $enreg_html = "<div><span class='fw-bold text-dark'>{$date_e}</span><br><small class='text-muted'><i class='ti ti-user ti-xs'></i> {$nom_e}</small></div>";
    } else {
        $enreg_html = "<span class='text-muted'>-</span>";
    }

    // 3. Statut Badge
    $statut_badge = ($row['statut'] === 'Nouveau') ? '<span class="badge bg-label-info">Nouveau</span>' : '<span class="badge bg-label-success">Enregistré</span>';

    // 4. Les Boutons d'Action b les conditions
    $ref = urlencode($row['reference']);
    
    $actions = '
    <div class="dropdown">
        <button type="button" class="btn btn-sm btn-primary p-1 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
            <i class="ti ti-dots-vertical"></i>
        </button>
        <div class="dropdown-menu">';
            
    // Scanner (Dima kayna)
    $actions .= '<a class="dropdown-item" href="Reception.php?reference='.$ref.'"><i class="ti ti-scan me-1"></i> Scanner / Gérer</a>';
    
    // Les conditions 3la 7sab Statut
    if($row['statut'] === 'Nouveau'){
        $actions .= '<div class="dropdown-divider"></div>';
        $actions .= '<form action="operations/Modifier/Enregistrer" method="post">'
            . valimexFormTokenField('confirm-receipt')
            . '<input type="hidden" name="reference" value="' . parcelText($row['reference']) . '">'
            . '<button type="submit" class="dropdown-item text-success"><i class="ti ti-check me-1"></i> Enregistrer</button></form>';
        $actions .= '<a class="dropdown-item text-danger" href="javascript:void(0);" onclick="SupprimerBon('.$row['id'].')"><i class="ti ti-trash me-1"></i> Supprimer</a>';
    } else {
        $actions .= '<div class="dropdown-divider"></div>';
        $actions .= '<a class="dropdown-item" href="View.php?reference='.$ref.'"><i class="ti ti-eye me-1"></i> Voir Détails</a>';
    }
    
    $actions .= '</div></div>';

    // Push l data f array
    $data[] = array(
        "reference" => '<span class="fw-bold text-primary">'.htmlspecialchars($row['reference']).'</span>',
        "hub_nom" => htmlspecialchars($row['hub_nom'] ?? '-'),
        "creation_info" => $creation_html,
        "enregistrement_info" => $enreg_html,
        "statut" => $statut_badge,
        "total_colis" => '<span class="badge bg-secondary">'.$row['total_colis'].'</span>',
        "actions" => $actions
    );
}

// Return JSON ll DataTables
$response = array(
    "draw" => intval($draw),
    "iTotalRecords" => $totalRecords,
    "iTotalDisplayRecords" => $totalRecordwithFilter,
    "aaData" => $data
);

echo json_encode($response);
?>
