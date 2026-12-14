<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Vendor_View.php';

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. CHARGER LA LISTE AVEC DATATABLES SERVER-SIDE
    if ($action == 'load_list') {
        
        // Paramètres envoyés par DataTables
        $draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
        $start = max(0, (int) ($_POST['start'] ?? 0));
        $length = max(1, min(100, (int) ($_POST['length'] ?? 10)));
        $searchValue = isset($_POST['search']['value']) ? $_POST['search']['value'] : '';

        // Conditions de base
        $where = " WHERE 1=1 ";
        $params = [];

        // Filtres personnalisés
        if (!empty($_POST['ville'])) {
            $where .= " AND ville_ramassage = ? ";
            $params[] = $_POST['ville'];
        }
        if (!empty($_POST['zone'])) {
            $where .= " AND zone_ramassage = ? ";
            $params[] = $_POST['zone'];
        }
        if (!empty($_POST['statut'])) {
            $where .= " AND statut_compte = ? ";
            $params[] = $_POST['statut'];
        }

        // Recherche Globale DataTables (searchValue)
        if (!empty($searchValue)) {
            $where .= " AND (nom_complet LIKE ? OR nom_store LIKE ? OR telephone LIKE ? OR code_vendeur LIKE ?) ";
            $searchWildcard = "%" . $searchValue . "%";
            $params[] = $searchWildcard;
            $params[] = $searchWildcard;
            $params[] = $searchWildcard;
            $params[] = $searchWildcard;
        }

        // 1. Compter le total des records (sans filtres)
        $stmtTotal = $pdo->query("SELECT COUNT(*) FROM vendeurs");
        $recordsTotal = $stmtTotal->fetchColumn();

        // 2. Compter le total filtré
        $stmtFiltered = $pdo->prepare("SELECT COUNT(*) FROM vendeurs " . $where);
        $stmtFiltered->execute($params);
        $recordsFiltered = $stmtFiltered->fetchColumn();

        // 3. Ordre et Tri
        // DataTables envoie l'index de la colonne et la direction
        $orderColumnIndex = (int) ($_POST['order'][0]['column'] ?? 0);
        $orderDir = strtolower((string) ($_POST['order'][0]['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        
        $columnsMapping = [
            0 => 'id', 
            1 => 'telephone', 
            2 => 'ville_ramassage', 
            3 => 'total_colis', 
            4 => 'statut_compte'
        ];
        $orderBy = isset($columnsMapping[$orderColumnIndex]) ? $columnsMapping[$orderColumnIndex] : 'id';
        
        $sql = 'SELECT id, nom_complet, nom_store, image_profil, telephone, email, ville_ramassage,
            zone_ramassage, total_colis, statut_compte, setup_pending FROM vendeurs ' . $where
            . " ORDER BY $orderBy $orderDir LIMIT $start, $length";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $vendeurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 4. Formater les données pour DataTables
        $data = [];
        foreach ($vendeurs as $v) {
            // Image
            $img = !empty($v['image_profil']) ? $v['image_profil'] : 'default_avatar.png';
            $imgPath = Cdn_URL_ . "doc/avatars/" . htmlspecialchars($img);

            // Statut
            $statusColor = 'secondary';
            if ($v['statut_compte'] == 'actif') $statusColor = 'success';
            elseif ($v['statut_compte'] == 'suspendu') $statusColor = 'warning';
            elseif ($v['statut_compte'] == 'bloque') $statusColor = 'danger';

            // HTML pour les colonnes
            $profilHtml = '
                <div class="d-flex align-items-center">
                    <div class="avatar avatar-sm me-3">
                        <img src="' . $imgPath . '" alt="Avatar" class="rounded-circle" style="width:32px; height:32px; object-fit:cover;">
                    </div>
                    <div class="d-flex flex-column">
                        <span class="fw-medium text-heading">' . htmlspecialchars($v['nom_complet']) . '</span>
                        <small class="text-muted">' . htmlspecialchars($v['nom_store']) . '</small>
                    </div>
                </div>';

            $contactHtml = '
                <div class="d-flex flex-column">
                    <span><i class="ti ti-phone text-muted me-1"></i>' . htmlspecialchars($v['telephone']) . '</span>
                    <small class="text-muted">' . htmlspecialchars($v['email']) . '</small>
                </div>';

            $localisationHtml = htmlspecialchars($v['ville_ramassage']) . '<br><small class="text-muted">' . htmlspecialchars($v['zone_ramassage']) . '</small>';
            
            $colisHtml = '<span class="badge bg-label-info">' . htmlspecialchars($v['total_colis']) . ' colis</span>';
            
            $statutHtml = '<span class="badge bg-label-' . $statusColor . '">' . ucfirst(htmlspecialchars($v['statut_compte'])) . '</span>';

            // Boutons d'actions
            $sellerId = (int) $v['id'];
            $menuId = 'vendor-actions-' . $sellerId;
            $available = $v['statut_compte'] === 'actif' && (int) $v['setup_pending'] === 0;
            $actionsHtml = '
                <div class="dropdown">
                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" id="' . $menuId . '"
                        data-bs-toggle="dropdown" data-vendor-actions-toggle aria-expanded="false" aria-label="Afficher les actions">
                        <i class="ti ti-dots-vertical" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu" aria-labelledby="' . $menuId . '">';
            if (valimexCanRoute('admin', 'operations/Open_Vendor_Account', 'POST')) {
                $actionsHtml .= '
                        <form method="post" target="_blank" rel="noopener" data-vendor-open
                            action="' . parcelText(Admin_URL_ . 'operations/Open_Vendor_Account') . '" class="m-0">
                            ' . valimexFormTokenField('admin-vendor-view') . '
                            <input type="hidden" name="seller_id" value="' . $sellerId . '">
                            <input type="hidden" name="seller_signature" value="' . valimexVendorViewRowSignature($sellerId) . '">
                            <button type="submit" class="dropdown-item"' . ($available ? '' : ' disabled') . '>
                                <i class="ti ti-external-link me-1" aria-hidden="true"></i> Ouvrir le compte vendeur
                            </button>
                        </form>';
            }

            if (!valimexManagedAccess('admin')) {
                $actionsHtml .= '
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="Details_Vendeur?id=' . $v['id'] . '"><i class="ti ti-eye me-1"></i> Voir détails</a>
                        <a class="dropdown-item" href="Modifier_Vendeur?id=' . $v['id'] . '"><i class="ti ti-pencil me-1"></i> Modifier</a>
                        <div class="dropdown-divider"></div>';

                if ($v['statut_compte'] == 'bloque') {
                    $actionsHtml .= '<a class="dropdown-item btn-status text-success" href="javascript:void(0);" data-id="' . $v['id'] . '" data-status="actif"><i class="ti ti-check me-1"></i> Activer</a>';
                } else {
                    $actionsHtml .= '<a class="dropdown-item btn-status text-warning" href="javascript:void(0);" data-id="' . $v['id'] . '" data-status="bloque"><i class="ti ti-ban me-1"></i> Bloquer</a>';
                }
                $actionsHtml .= '
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item btn-delete text-danger" href="javascript:void(0);" data-id="' . $v['id'] . '"><i class="ti ti-trash me-1"></i> Désactiver</a>';
            }
            $actionsHtml .= '</div></div>';

            // Ajouter à l'array data
            $data[] = [
                "profil" => $profilHtml,
                "contact" => $contactHtml,
                "localisation" => $localisationHtml,
                "colis" => $colisHtml,
                "statut" => $statutHtml,
                "actions" => $actionsHtml
            ];
        }

        // Réponse JSON attendue par DataTables
        echo json_encode([
            "draw" => $draw,
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data" => $data
        ]);
        exit;
    }

    // ... LES AUTRES ACTIONS (get_details, change_status, delete) KIB9AOU KIMA HOMA ...
    
    // 2. RECUPERER LES DETAILS POUR LE MODAL (VIEW)
    elseif ($action == 'get_details') {
        if (valimexManagedAccess('admin')) valimexDenyAccess();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            http_response_code(400);
            exit;
        }
        header('Cache-Control: no-store');
        $stmt = $pdo->prepare('SELECT code_vendeur, nom_complet, nom_store, email, telephone,
            ville_ramassage, zone_ramassage, banque, rib, total_fonds_verses, image_profil FROM vendeurs WHERE id = ?');
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
        exit;
    }

    elseif (in_array($action, ['change_status', 'delete'], true)) {
        if (valimexManagedAccess('admin')) valimexDenyAccess();
        valimexRequireFormToken('admin-seller-account');
        require_once __DIR__ . '/../../../Config/Managed_Accounts.php';
        $id = valimexLocationId($_POST['id'] ?? null);
        $status = $action === 'delete' ? 'bloque' : valimexPostText('statut');
        if (!$id || !in_array($status, ['actif', 'bloque'], true)) {
            http_response_code(400);
            exit;
        }
        try {
            valimexSetManagedStatus($pdo, 'seller', $id, $status === 'actif', (int) $user_id, blockSeller: true);
            echo 'success';
        } catch (Throwable $error) {
            http_response_code(422);
            echo json_encode(['message' => valimexSafeError($error)]);
        }
        exit;
    }
}
