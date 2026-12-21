<?php

function valimexAccessTable(string $role): array
{
    return match ($role) {
        'admin' => ['users', 'admin_id'],
        'seller' => ['vendeurs', 'seller_id'],
        'courier' => ['livreurs', 'courier_id'],
    };
}

function valimexAccessPortal(string $role): string
{
    return match ($role) {
        'admin' => 'Admin', 'seller' => 'Vendeur', 'courier' => 'Livreur',
    };
}

// GET also permits HEAD. A leading * marks POST-only routes, including read-only AJAX.
function valimexPermissionCatalog(string $role): array
{
    return match ($role) {
        'admin' => [
            'parcels.read' => ['Colis', 'Consulter les colis', ['Liste_Colis', 'Liste_Colis2', 'Colis_Info',
                '*operations/Get/fetch_colis', '*operations/Get/Historique']],
            'parcels.create' => ['Colis', 'Créer un colis', ['Ajouter_Colis', '*operations/Add/Colis']],
            'parcels.archive' => ['Colis', 'Archiver les colis', ['*operations/Edit/Archive_Colis']],
            'parcels.archive.read' => ['Colis', 'Consulter les archives des colis', ['Archive_Colis']],
            'parcels.restore' => ['Colis', 'Restaurer les colis archivés', ['*operations/Edit/Restore_Parcel']],
            'parcels.purge' => ['Colis', 'Supprimer définitivement les colis archivés', ['*operations/Delete/Purge_Parcel']],
            'pickups.read' => ['Ramassages', 'Consulter les ramassages', ['Liste_Bon_Ramassage']],
            'locations.read' => ['Réseau', 'Consulter les hubs et leurs affectations', ['Hubs']],
            'payments.read' => ['Paiements', 'Consulter les bons de paiement', ['Liste_Bon_Paiement_Pour_Vendeur', 'Liste_Bon_Paiement_Pour_Livreur']],
            'vendors.open_account' => ['Vendeurs', 'Consulter la liste des vendeurs', [
                'Vendeurs', '*operations/Get/vendeurs',
            ]],
            'vendors.impersonate' => ['Vendeurs', 'Agir temporairement dans un compte vendeur', [
                'Vendeurs', '*operations/Get/vendeurs', '*operations/Open_Vendor_Account', '*operations/Vendor_View_Return',
            ]],
        ],
        'seller' => [
            'parcels.read' => ['Colis', 'Consulter ses colis', ['List_Colis', 'Detail_Commande',
                '*operations/Get/Historique', 'operations/Get/Colis', 'operations/Get/Stock_Photo']],
            'parcels.create' => ['Colis', 'Créer ses colis', ['Nouvelle_Colis', '*operations/Add/Colis',
                'operations/Get/Parcel_Options', 'operations/Get/Stock_Photo']],
            'parcels.edit' => ['Colis', 'Modifier ses colis admissibles', ['Modifier_Colis', '*operations/Modifier/Colis']],
            'parcels.archive' => ['Colis', 'Archiver ses colis', ['*operations/Modifier/Parcel_Archive']],
            'pickups.read' => ['Ramassages', 'Consulter ses ramassages', ['List_Ramassage', 'Detail_Ramassage', 'Nouvelle_Ramassage_Colis', 'operations/Get/Bon_Ramassage']],
            'stock.read' => ['Stock', 'Consulter son stock', ['List_Stock', 'operations/Get/Stock_Photo']],
            'stock.create' => ['Stock', 'Déposer du stock', ['Nouveau_Stock', '*operations/Add/Stock',
                'Nouvelle_Ramassage_Colis', 'Nouvelle_Ramassage_Stock', '*operations/Add/Ramassage_Stock']],
            'payments.read' => ['Paiements', 'Consulter ses paiements', ['Demande_Paiement', 'Liste_Factures']],
            'help.read' => ['Assistance', 'Consulter la documentation', ['Documentation']],
        ],
        'courier' => [
            'parcels.read' => ['Colis', 'Consulter ses colis affectés', ['Liste_Colis', 'Detail_Commande']],
            'pickups.read' => ['Ramassages', 'Consulter ses ramassages affectés', ['Ramassage_Colis']],
            'payments.read' => ['Paiements', 'Consulter ses bons de paiement', ['Bons_Paiement']],
        ],
    };
}

function valimexAccountGrants(PDO $pdo, string $role, int $id): array
{
    [, $owner] = valimexAccessTable($role);
    $stmt = $pdo->prepare("SELECT permission_code FROM account_permission_grants WHERE $owner = ? ORDER BY permission_code");
    $stmt->execute([$id]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function valimexManagedAccess(string $role): bool
{
    return !empty($GLOBALS['valimex_access_managed'][$role]);
}

function valimexCanRoute(string $role, string $route, string $method = 'GET'): bool
{
    $route = strtolower(preg_replace('/\.php$/i', '', trim($route, '/')));
    if (!valimexManagedAccess($role)) {
        return true;
    }
    $self = ['index', 'dashboard', 'parametre_account', 'parametre_security', 'operations/logout'];
    if (in_array($route, $self, true)) {
        return true;
    }
    $grantKey = $role . ':' . (int) $_SESSION['user_id'];
    $GLOBALS['valimex_request_grants'][$grantKey] ??= valimexAccountGrants($GLOBALS['pdo'], $role, (int) $_SESSION['user_id']);
    $allowed = $GLOBALS['valimex_request_grants'][$grantKey];
    $route = $method === 'POST' ? '*' . $route : $route;
    if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
        return false;
    }
    foreach (valimexPermissionCatalog($role) as $code => [, , $routes]) {
        if (in_array($code, $allowed, true) && in_array($route, array_map('strtolower', $routes), true)) {
            return true;
        }
    }
    return false;
}

function valimexCurrentScript(): string
{
    $root = str_replace('\\', '/', dirname(__DIR__)) . '/';
    $file = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    return strncasecmp($file, $root, strlen($root)) === 0 ? substr($file, strlen($root)) : '';
}

function valimexDenyAccess(): never
{
    http_response_code(403);
    header('Cache-Control: no-store');
    if (str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        header('Content-Type: application/json; charset=UTF-8');
        exit(json_encode(['success' => false, 'message' => 'Accès non autorisé.']));
    }
    exit('Accès non autorisé.');
}

function valimexEnforcePortalAccess(string $role): void
{
    $script = valimexCurrentScript();
    $prefix = valimexAccessPortal($role) . '/';
    if (valimexManagedAccess($role) && (strncasecmp($script, $prefix, strlen($prefix)) !== 0
        || !valimexCanRoute($role, substr($script, strlen($prefix)), $_SERVER['REQUEST_METHOD']))) {
        valimexDenyAccess();
    }
}
