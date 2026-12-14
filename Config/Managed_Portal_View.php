<?php
$workspacePortal = valimexAccessPortal($workspaceRole);
$path = $workspaceRole === 'admin' ? Admin_URL_ : Website_URL_ . $workspacePortal . '/';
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
if ($managedSection === 'parcels') {
    $source = 'expeditions';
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
    } elseif ($workspaceRole === 'seller' && is_string($_GET['statu'] ?? null) && $_GET['statu'] !== '') {
        $statusFilter = mb_substr($_GET['statu'], 0, 60);
        $filterValues = [];
        $conditions[] = substr(preg_replace('/:\w+/', '?', parcelStatusFilter($statusFilter, $filterValues)), 5);
        array_push($params, ...array_values($filterValues));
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
$sql = 'SELECT ' . implode(', ', array_keys($columns)) . " FROM $source$where ORDER BY id DESC LIMIT 20 OFFSET $offset";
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
            <?php if ($statusFilter !== ''): ?><input type="hidden" name="statu" value="<?= parcelText($statusFilter) ?>"><?php endif; ?>
            <button class="btn btn-outline-primary" type="submit">Rechercher</button>
        </form>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table directory-table">
            <thead><tr><?php foreach ($columns as $label): ?><th scope="col"><?= parcelText($label) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <?php foreach ($columns as $column => $label): ?>
                        <td data-label="<?= parcelText($label) ?>">
                            <?php if ($column === 'status_code'): ?>
                                <?= parcelStatusBadge((string) $item[$column]) ?>
                            <?php elseif ($column === 'tracking_code' && $detail === ''): ?>
                                <a href="<?= $path . $detailRoute ?>?id=<?= rawurlencode($item[$column]) ?>"><?= parcelText($item[$column]) ?></a>
                            <?php else: ?>
                                <?= parcelText($item[$column] ?? '—') ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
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
        <?php $listFilters = array_filter(['q' => $query, 'statu' => $statusFilter]); ?>
        <nav class="directory-pages" aria-label="Pagination">
            <?php if ($page > 1): ?><a href="?<?= parcelText(http_build_query($listFilters + ['page' => $page - 1])) ?>">Précédent</a><?php endif; ?>
            <span>Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="?<?= parcelText(http_build_query($listFilters + ['page' => $page + 1])) ?>">Suivant</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
