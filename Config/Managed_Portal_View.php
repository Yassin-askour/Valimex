<?php
$workspacePortal = valimexAccessPortal($workspaceRole);
$path = match ($workspaceRole) {
    'admin' => Admin_URL_,
    'seller' => Vendeur_URL_,
    default => Website_URL_ . $workspacePortal . '/',
};
if ($managedSection === 'home'):
    $shortcuts = match ($workspaceRole) {
        'admin' => ['Liste_Colis' => 'Colis', 'Ajouter_Colis' => 'Ajouter un colis', 'Liste_Bon_Ramassage' => 'Ramassages',
            'Hubs' => 'Hubs', 'Liste_Bon_Paiement_Pour_Vendeur' => 'Paiements vendeurs', 'Liste_Bon_Paiement_Pour_Livreur' => 'Paiements livreurs'],
        'seller' => ['List_Colis' => 'Mes colis', 'Nouvelle_Colis' => 'Ajouter un colis', 'List_Ramassage' => 'Ramassages',
            'List_Stock' => 'Mon stock', 'Nouveau_Stock' => 'Déposer du stock', 'Demande_Paiement' => 'Mes paiements', 'Documentation' => 'Documentation'],
        'courier' => ['Liste_Colis' => 'Mes colis affectés', 'Ramassage_Colis' => 'Mes ramassages', 'Bons_Paiement' => 'Mes paiements'],
    };
    $shortcuts['Parametre_Account'] = 'Mon compte';
    ?>
    <div class="card directory-panel">
        <h2>Accès à votre espace</h2>
        <div class="directory-shortcuts">
            <?php foreach ($shortcuts as $route => $label): if (valimexCanRoute($workspaceRole, $route)): ?>
                <a class="btn btn-outline-primary" href="<?= $path . $route ?>"><?= parcelText($label) ?></a>
            <?php endif; endforeach; ?>
        </div>
    </div>
    <?php return;
endif;

$detail = '';
$conditions = [];
$params = [];
$query = isset($_GET['q']) && is_string($_GET['q']) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$statusFilter = '';
$sellerParcelList = false;
$sellerListCategory = 'tous';
$canArchive = false;
if ($managedSection === 'parcels') {
    $source = 'active_expeditions';
    $columns = ['tracking_code' => 'Référence', 'client_name' => 'Destinataire', 'client_ville' => 'Ville',
        'status_code' => 'Statut', 'creation_date' => 'Date de création'];
    $searchColumn = 'tracking_code';
    if ($workspaceRole !== 'admin') {
        $conditions[] = ($workspaceRole === 'seller' ? 'vendeur_id' : 'livreur_id') . ' = ?';
        $params[] = (int) $user_id;
    }
    if (in_array(strtolower(pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_FILENAME)), ['detail_commande', 'colis_info'], true)) {
        $detail = is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '';
        $conditions[] = 'tracking_code = ?';
        $params[] = $detail;
        if ($workspaceRole === 'admin' && ($_GET['archive'] ?? '') === '1' && valimexCanRoute('admin', 'Archive_Colis')) {
            if (($_GET['source'] ?? '') === 'colis') {
                $source = '(SELECT id, colis_id AS tracking_code, client_name, client_ville, statu AS statut,
                    status_code, creation_date FROM colis WHERE archive <> 0) archived_legacy';
            } else {
                $source = 'expeditions';
                $conditions[] = 'is_archive <> 0';
            }
        }
    } elseif ($workspaceRole === 'seller') {
        require_once __DIR__ . '/../Vendeur/includes/Parcel_Archive.php';
        require_once __DIR__ . '/../Vendeur/includes/Parcel_Categories.php';
        $canArchive = sellerCanArchiveParcels();
        $sellerParcelList = true;
        [$sellerListCategory, $statusFilter] = sellerParcelListSelection($_GET['categorie'] ?? null, $_GET['statu'] ?? null);
        $filterValues = [];
        $filter = sellerParcelCategoryFilter($sellerListCategory, $filterValues);
        if ($statusFilter !== '') $filter .= parcelStatusFilter($statusFilter, $filterValues);
        if ($filter !== '') {
            $conditions[] = '(' . substr(preg_replace('/:\w+/', '?', $filter), 5) . ')';
            array_push($params, ...array_values($filterValues));
        }
        if (!isset($_GET['q']) && is_string($_GET['recherche'] ?? null)) {
            $query = mb_substr(trim($_GET['recherche']), 0, 100);
        }
    } elseif ($workspaceRole === 'admin') {
        $canArchive = valimexCanRoute('admin', 'operations/Edit/Archive_Colis', 'POST');
    }
} elseif ($managedSection === 'pickups') {
    $source = 'ramassage';
    $columns = ['ramassage_id' => 'Référence', 'vendeur_ville' => 'Ville', 'quantite' => 'Colis', 'statu' => 'Statut'];
    $searchColumn = 'ramassage_id';
    if ($workspaceRole === 'courier') {
        $conditions[] = 'livreur_id = ?';
        $params[] = (int) $user_id;
    }
} elseif ($managedSection === 'locations') {
    $source = 'hubs';
    $columns = ['nom' => 'Hub', 'ville' => 'Ville', 'zone' => 'Zone', 'statut' => 'Statut'];
    $searchColumn = 'nom';
} else {
    $courierPayment = $workspaceRole === 'courier' || $managedSection === 'courier-payments';
    $source = $courierPayment ? 'bons_paiement_livreur' : 'payment';
    $columns = ['reference' => 'Référence', ($courierPayment ? 'statut' : 'statu') => 'Statut',
        ($courierPayment ? 'net_a_payer' : 'revenu_total') => 'Net (DH)', 'date_creation' => 'Date'];
    $searchColumn = 'reference';
    if ($workspaceRole !== 'admin') {
        $conditions[] = ($courierPayment ? 'livreur_id' : 'vendeur_id') . ' = ?';
        $params[] = (int) $user_id;
    }
}
if ($query !== '') {
    $conditions[] = "$searchColumn LIKE ? ESCAPE '!'";
    $params[] = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$count = $pdo->prepare("SELECT COUNT(*) FROM $source" . $where);
$count->execute($params);
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / 20));
$page = max(1, min($pages, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1));
$offset = ($page - 1) * 20;
$sql = 'SELECT ' . implode(', ', array_keys($columns)) . ($canArchive ? ', id' : '')
    . " FROM $source$where ORDER BY id DESC LIMIT 20 OFFSET $offset";
$statement = $pdo->prepare($sql);
$statement->execute($params);
$items = $statement->fetchAll(PDO::FETCH_ASSOC);
if ($detail !== '' && !$items) {
    http_response_code(404);
}
$detailRoute = $workspaceRole === 'admin' ? 'Colis_Info' : 'Detail_Commande';
?>
<div class="card directory-panel">
    <?php if ($detail === ''): ?>
        <form class="directory-filters" method="get">
            <label>Rechercher par référence ou nom<input class="form-control" name="q" value="<?= parcelText($query) ?>" type="search" maxlength="100"></label>
            <?php if ($sellerParcelList): ?>
                <?php if ($sellerListCategory !== 'tous'): ?><input type="hidden" name="categorie" value="<?= parcelText($sellerListCategory) ?>"><?php endif; ?>
                <div class="directory-field">
                    <label class="mb-1" for="seller-directory-status">Statut</label>
                    <select class="form-select" id="seller-directory-status" name="statu">
                        <option value="">Tous les statuts de la liste</option>
                        <?= sellerParcelStatusOptions($sellerListCategory, $statusFilter) ?>
                    </select>
                </div>
            <?php endif; ?>
            <button class="btn btn-outline-primary" type="submit">Rechercher</button>
        </form>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table directory-table">
            <thead><tr><?php foreach ($columns as $label): ?><th scope="col"><?= parcelText($label) ?></th><?php endforeach; ?>
                <?php if ($canArchive): ?><th scope="col">Action</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <?php foreach ($columns as $column => $label): ?>
                        <td data-label="<?= parcelText($label) ?>">
                            <?php if ($column === 'status_code'): ?>
                                <?= $workspaceRole === 'seller' ? sellerParcelStatusBadge((string) $item[$column]) : parcelStatusBadge((string) $item[$column]) ?>
                            <?php elseif ($column === 'tracking_code' && $detail === ''): ?>
                                <a href="<?= $path . $detailRoute ?>?id=<?= rawurlencode($item[$column]) ?>"><?= parcelText($item[$column]) ?></a>
                            <?php else: ?>
                                <?= parcelText($item[$column] ?? '—') ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <?php if ($canArchive): ?>
                        <?php $managedMenuId = 'managed-parcel-menu-' . (int) $item['id']; ?>
                        <td data-label="Action">
                            <div class="seller-parcel-row-actions">
                                <button type="button" class="btn btn-icon btn-text-secondary rounded-pill seller-parcel-menu-trigger"
                                    data-seller-parcel-menu-toggle aria-controls="<?= $managedMenuId ?>" aria-haspopup="menu"
                                    aria-expanded="false" aria-label="Actions du colis <?= parcelText($item['tracking_code']) ?>">
                                    <i class="ti ti-dots-vertical" aria-hidden="true"></i>
                                </button>
                                <div id="<?= $managedMenuId ?>" class="seller-parcel-menu" role="menu" hidden
                                    aria-label="Actions du colis <?= parcelText($item['tracking_code']) ?>">
                                    <a class="seller-parcel-menu-item" role="menuitem" href="<?= $path ?><?= $detailRoute ?>?id=<?= rawurlencode($item['tracking_code']) ?>">
                                        <i class="ti ti-file-description" aria-hidden="true"></i> Voir les détails
                                    </a>
                                    <button class="seller-parcel-menu-item text-danger" role="menuitem" type="button" data-seller-parcel-archive="archive"
                                        data-parcel-id="<?= (int) $item['id'] ?>" data-parcel-code="<?= parcelText($item['tracking_code']) ?>">
                                        <i class="ti ti-archive" aria-hidden="true"></i> Supprimer
                                    </button>
                                </div>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$items): ?><p class="directory-empty">Aucun résultat.</p><?php endif; ?>
    <?php if ($managedSection === 'parcels' && $workspaceRole === 'seller' && $detail !== '' && $items
        && valimexCanRoute('seller', 'Modifier_Colis')): ?>
        <a class="btn btn-outline-primary" href="<?= $path ?>Modifier_Colis?id=<?= rawurlencode($detail) ?>">Modifier le colis</a>
    <?php endif; ?>
    <?php if ($pages > 1): ?>
        <?php $listFilters = array_filter(['q' => $query, 'statu' => $statusFilter, 'categorie' => $sellerListCategory === 'tous' ? '' : $sellerListCategory]); ?>
        <nav class="directory-pages" aria-label="Pagination">
            <?php if ($page > 1): ?><a href="?<?= parcelText(http_build_query($listFilters + ['page' => $page - 1])) ?>">Précédent</a><?php endif; ?>
            <span>Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="?<?= parcelText(http_build_query($listFilters + ['page' => $page + 1])) ?>">Suivant</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
<?php if ($canArchive) {
    $archiveModalRole = $workspaceRole;
    $archiveModalActions = ['archive'];
    require __DIR__ . '/Parcel_Archive_Modal.php';
} ?>
