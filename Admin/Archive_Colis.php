<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
if (!valimexCanRoute('admin', 'Archive_Colis')) valimexDenyAccess();

$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$sorts = ['recent' => 'archived_at DESC', 'oldest' => 'archived_at IS NULL, archived_at ASC',
    'reference' => 'tracking_code ASC', 'vendor' => 'vendor ASC'];
$sort = is_string($_GET['sort'] ?? null) && isset($sorts[$_GET['sort']]) ? $_GET['sort'] : 'recent';
$canRestore = valimexCanRoute('admin', 'operations/Edit/Restore_Parcel', 'POST');
$canDelete = valimexCanRoute('admin', 'operations/Delete/Purge_Parcel', 'POST');

$criteria = $bindings = [];
if ($search !== '') {
    $criteria[] = '(p.tracking_code LIKE ? OR p.vendor LIKE ? OR p.client_name LIKE ? OR p.client_ville LIKE ?)';
    $bindings = array_fill(0, 4, '%' . $search . '%');
}
if (isset(parcelCatalog()['statuses'][$status])) {
    $criteria[] = 'p.status_code = ?';
    $bindings[] = $status;
}
$where = $criteria ? ' WHERE ' . implode(' AND ', $criteria) : '';
$parcels = "FROM (
    SELECT 'expeditions' AS source, id, tracking_code, vendeur_id, vendeur_name AS vendor,
        client_name, client_ville, status_code, statut FROM expeditions WHERE is_archive <> 0
    UNION ALL
    SELECT 'colis', id, colis_id, vendeur_id, vendeur_name, client_name, client_ville, status_code, statu
        FROM colis WHERE archive <> 0
) p";
$count = $pdo->prepare('SELECT COUNT(*) ' . $parcels . $where);
$count->execute($bindings);
$total = (int) $count->fetchColumn();
$pageSize = 25;
$pages = max(1, (int) ceil($total / $pageSize));
$page = max(1, min($pages, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1));
$offset = ($page - 1) * $pageSize;
$stmt = $pdo->prepare("SELECT p.*, a.archived_at, a.archived_by_role, a.archived_by_id,
        CASE a.archived_by_role WHEN 'admin' THEN u.name WHEN 'seller' THEN v.nom_complet END AS actor_name
    $parcels LEFT JOIN seller_parcel_archives a ON a.id = (
        SELECT MAX(open_archive.id) FROM seller_parcel_archives open_archive
        WHERE open_archive.parcel_source = p.source AND open_archive.expedition_id = p.id AND open_archive.restored_at IS NULL
    )
    LEFT JOIN users u ON a.archived_by_role = 'admin' AND u.id = a.archived_by_id
    LEFT JOIN vendeurs v ON a.archived_by_role = 'seller' AND v.id = a.archived_by_id
    $where ORDER BY {$sorts[$sort]}, p.source, p.id DESC LIMIT $pageSize OFFSET $offset");
$stmt->execute($bindings);
$archiveRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$archivePageFilters = array_filter(['q' => $search, 'status' => $status, 'sort' => $sort]);
$workspaceRole = 'admin';
$workspaceTitle = 'Archive Colis';
$workspaceView = __DIR__ . '/includes/Parcel_Archive_View.php';
$workspaceScript = 'assets/js/seller-parcel-actions.js?v=2';
require __DIR__ . '/../Config/Portal_Workspace.php';
