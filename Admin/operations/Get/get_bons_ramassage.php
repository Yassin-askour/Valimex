<?php
require "../../Config/config.php";
require '../verify.php';

// 1. Les variables li katsifet DataTables par défaut
$draw = $_POST['draw'] ?? 1;
$row = max(0, (int) ($_POST['start'] ?? 0));
$rowperpage = max(1, min(100, (int) ($_POST['length'] ?? 10))); // Ch7al men ligne f l'affichage
$searchValue = $_POST['search']['value'] ?? ''; // Recherche globale
$columnIndex = (int) ($_POST['order'][0]['column'] ?? 5); // L'index dyal l'colonne bach mratbin
$columnSortOrder = ($_POST['order'][0]['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC'; // asc ola desc

// 2. Les filtres custom dyalk li siftna f 'data: function(d)'
$filter_statut = $_POST['statut'] ?? '';
$filter_ville = $_POST['ville'] ?? '';
$filter_vendeur = $_POST['vendeur'] ?? '';
$filter_ramasseur = $_POST['ramasseur'] ?? '';
$filter_date = $_POST['date'] ?? '';

// Array bach n-mappiw l'index dyal DataTables m3a smyat l'columns f database
$columnNames = [
    0 => 'ramassage_id',
    1 => 'vendeur_name',
    2 => 'livreur_name',
    3 => 'vendeur_ville',
    4 => 'quantite',
    5 => 'id', // Nratbo b l'id ola creation_date
    6 => 'statu'
];
$columnName = $columnNames[$columnIndex] ?? 'id';

// 3. Construction dyal la requête (WHERE)
$searchQuery = " WHERE 1=1 ";
$searchArray = [];

// Appliquer la recherche globale (DataTables Search Input)
if (!empty($searchValue)) {
    $searchQuery .= " AND (ramassage_id LIKE :search OR vendeur_name LIKE :search OR vendeur_ville LIKE :search) ";
    $searchArray[':search'] = "%$searchValue%";
}

// Appliquer les Filtres
if (!empty($filter_statut)) {
    $searchQuery .= " AND statu = :statut ";
    $searchArray[':statut'] = $filter_statut;
}
if (!empty($filter_ville)) {
    $searchQuery .= " AND vendeur_ville LIKE :ville ";
    $searchArray[':ville'] = "%$filter_ville%";
}
if (!empty($filter_vendeur)) {
    $searchQuery .= " AND vendeur_name LIKE :vendeur ";
    $searchArray[':vendeur'] = "%$filter_vendeur%";
}
if (!empty($filter_ramasseur)) {
    $searchQuery .= " AND livreur_name LIKE :ramasseur ";
    $searchArray[':ramasseur'] = "%$filter_ramasseur%";
}
if (!empty($filter_date)) {
    // Si tu as un vrai champ DATE ou DATETIME dans ta DB :
    // $searchQuery .= " AND DATE(creation_date) = :date ";
    // Si tu n'as que le texte creation_date_text, il faudra l'adapter, mais l'ideal est d'utiliser un vrai champ date.
    $searchQuery .= " AND creation_date LIKE :date ";
    $searchArray[':date'] = "%$filter_date%";
}

// 4. Calculer le total des lignes (Sans filtres)
$stmt = $pdo->query("SELECT COUNT(*) AS allcount FROM ramassage");
$records = $stmt->fetch();
$totalRecords = $records['allcount'];

// 5. Calculer le total des lignes (Avec filtres)
$stmt = $pdo->prepare("SELECT COUNT(*) AS allcount FROM ramassage " . $searchQuery);
$stmt->execute($searchArray);
$records = $stmt->fetch();
$totalRecordwithFilter = $records['allcount'];

// 6. Récupérer les données avec LIMIT et ORDER BY
$sql = "SELECT * FROM ramassage " . $searchQuery . " ORDER BY " . $columnName . " " . $columnSortOrder . " LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);

// Bind params dynamiquement
foreach ($searchArray as $key => $search) {
    $stmt->bindValue($key, $search, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', (int)$rowperpage, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$row, PDO::PARAM_INT);
$stmt->execute();

$empRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
$data = [];

// 7. Formater les données kima bghinahom ybano f l'HTML
foreach ($empRecords as $row) {
    $livreur = !empty($row['livreur_name']) ? htmlspecialchars($row['livreur_name']) : '<span class="text-muted">Non assigné</span>';

    // Les boutons d'action
    $actions = "
        <div class='d-flex align-items-center justify-content-center'>
            <a href='Voir_Ramassage.php?id=" . $row['id'] . "' class='btn btn-icon btn-sm btn-text-secondary rounded-pill waves-effect' title='Détails'>
                <i class='ti ti-eye'></i>
            </a>
            <button onclick='changeRamasseur(" . $row['id'] . ")' class='btn btn-icon btn-sm btn-text-warning rounded-pill waves-effect' title='Changer le Ramasseur'>
                <i class='ti ti-user-circle'></i>
            </button>
        </div>
    ";

    // Les clés hna homa nafshom li 3tit f l'JS f la partie (columns -> data)
    $data[] = array(
        "reference" => "<span class='fw-medium text-primary'>" . htmlspecialchars($row['ramassage_id']) . "</span>",
        "vendeur"   => htmlspecialchars($row['vendeur_name']),
        "ramasseur" => $livreur,
        "ville"     => htmlspecialchars($row['vendeur_ville']),
        "colis"     => htmlspecialchars($row['quantite']) . " Colis",
        "date"      => htmlspecialchars($row['creation_date_text']),
        "statut"    => "<span class='badge bg-label-" . $classList[$row["statu"]] . " change-statu' 
                            style='cursor: pointer;' 
                            onclick=\"openModal('" . $row['id'] . "', '" . addslashes($row['statu']) . "')\">
                            " . htmlspecialchars($row['statu']) . "
                        </span>",
        "actions"   => $actions
    );
}

// 8. Retourner le JSON à DataTables
$response = array(
    "draw" => intval($draw),
    "iTotalRecords" => $totalRecords,
    "iTotalDisplayRecords" => $totalRecordwithFilter,
    "aaData" => $data
);

echo json_encode($response);
