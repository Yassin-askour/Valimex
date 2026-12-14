<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require_once __DIR__ . '/../Config/Managed_Accounts.php';

if (!valimexUserManagement()) {
    valimexDenyAccess();
}
$directoryUrl = Admin_URL_ . 'Utilisateurs';
$types = valimexManagedTypes();
$getText = static fn (string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$selectedRole = $getText('account');
$selectedId = valimexLocationId($_GET['user'] ?? null);
$creating = $getText('mode') === 'new';
$editing = $getText('mode') === 'edit';
if ($creating && (!isset($types[$selectedRole]) || $selectedRole === 'legacy')) {
    $selectedRole = 'seller';
}
$inputFields = ['name', 'email', 'phone', 'login', 'city', 'kind', 'address', 'cin', 'hub_id'];
$formValues = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    valimexRequireFormToken('user-management');
    $action = valimexPostText('account_action');
    $selectedRole = valimexPostText('account_role');
    $selectedId = valimexLocationId($_POST['account_id'] ?? null);
    $creating = $action === 'create';
    $editing = in_array($action, ['create', 'edit'], true);
    if (!in_array($selectedRole, ['seller', 'courier', 'admin'], true) ||
        !in_array($action, ['create', 'edit', 'activate', 'deactivate', 'invite'], true)
        || ($creating ? $selectedId !== 0 : !$selectedId)) {
        http_response_code(400);
        exit('Action ou compte invalide.');
    }
    $location = $directoryUrl . '?' . http_build_query(['account' => $selectedRole, 'user' => $selectedId]);
    try {
        if ($editing) {
            foreach ($inputFields as $field) {
                $formValues[$field] = valimexPostText($field);
            }
            $formValues['cin'] = strtoupper($formValues['cin']);
            $formValues['login'] = $selectedRole === 'seller' ? str_replace(' ', '_', $formValues['login']) : $formValues['login'];
            $requested = $_POST['grants'] ?? [];
            $limit = valimexPostText('restrict_access') === '1';
            $errors = valimexManagedGrantErrors($selectedRole, $requested);
            $existing = $selectedId ? valimexManagedRecord($pdo, $selectedRole, $selectedId) : null;
            if (!$creating && (!$existing || !valimexManagedEditable($selectedRole, $existing))) {
                valimexDenyAccess();
            }
            if (!$creating && !$limit && !(int) ($existing['managed_access'] ?? 0) && $requested) {
                $errors['permissions'] = 'Activez la limitation avant d’attribuer des permissions individuelles.';
            }
            if (!$errors) {
                [$selectedId, $errors] = valimexSaveManagedAccount($pdo, $selectedRole, $selectedId, $formValues,
                    $limit, $requested, (int) $user_id);
            }
            if (!$errors) {
                $location = $directoryUrl . '?' . http_build_query(['account' => $selectedRole, 'user' => $selectedId]);
                if ($creating) {
                    try {
                        valimexSendManagedInvite($pdo, $selectedRole, $selectedId, (int) $user_id);
                        message('Compte créé et invitation envoyée.', $location, 'success');
                    } catch (Throwable) {
                        message('Compte créé. L’envoi de l’invitation a échoué. Réessayez depuis la fiche du compte.', $location, 'warning');
                    }
                }
                message('Le compte et ses accès ont été enregistrés.', $location, 'success');
            }
        } elseif ($action === 'invite') {
            valimexSendManagedInvite($pdo, $selectedRole, $selectedId, (int) $user_id);
            message('Le lien d’accès a été envoyé.', $location, 'success');
        } else {
            valimexSetManagedStatus($pdo, $selectedRole, $selectedId, $action === 'activate', (int) $user_id);
            message('Le statut du compte a été enregistré.', $location, 'success');
        }
    } catch (Throwable $error) {
        $errors['form'] = valimexSafeError($error);
    }
    http_response_code(422);
}

$search = mb_substr($getText('q'), 0, 100);
$filterRole = $getText('type');
$filterStatus = $getText('status');
[$users, $total, $page, $pages] = valimexAccountDirectory($pdo, $search, $filterRole, $filterStatus,
    filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1);

$managedTarget = !$creating && $selectedId && isset($types[$selectedRole]) ? valimexManagedRecord($pdo, $selectedRole, $selectedId) : null;
if (!$creating && $selectedId && !$managedTarget) {
    http_response_code(404);
    $errors['form'] = 'Compte introuvable.';
}
$editable = ($creating || $managedTarget) && valimexManagedEditable($selectedRole, $managedTarget);
$editing = ($creating || $editing) && $editable;
$catalog = ($creating || $managedTarget) && $selectedRole !== 'legacy' ? valimexPermissionCatalog($selectedRole) : [];
$savedGrants = $managedTarget && (int) $managedTarget['managed_access'] === 1 ? valimexAccountGrants($pdo, $selectedRole, $selectedId) : [];
$grants = $savedGrants;
$limited = $creating || (int) ($managedTarget['managed_access'] ?? 0) === 1;
if ($editing && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $grants = is_array($_POST['grants'] ?? null) ? array_intersect(array_keys($catalog), array_filter($_POST['grants'], 'is_string')) : [];
    $limited = $limited || valimexPostText('restrict_access') === '1';
}
$defaults = $managedTarget ?? ['kind' => $selectedRole === 'courier' ? 'Livreur' : 'e-commerce'];
$formValues += $defaults;
$cities = $editing && $selectedRole === 'seller'
    ? $pdo->query("SELECT DISTINCT name FROM villes WHERE statu = 'Active' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) : [];
if ($managedTarget && $selectedRole === 'seller' && $managedTarget['city'] && !in_array($managedTarget['city'], $cities, true)) {
    array_unshift($cities, $managedTarget['city']);
}
$hubs = $editing && $selectedRole === 'courier'
    ? $pdo->query("SELECT h.id, h.nom, z.name AS zone FROM hubs h JOIN zones z ON z.id=h.zone_id
        WHERE h.statut IN ('Active','Activer') ORDER BY h.nom, h.id")->fetchAll(PDO::FETCH_ASSOC) : [];
$events = $managedTarget && $selectedRole !== 'legacy' ? valimexAccountEvents($pdo, $selectedRole, $selectedId) : [];

$workspaceRole = 'admin';
$workspaceTitle = 'Utilisateurs';
$workspaceView = __DIR__ . '/includes/User_Management_View.php';
$workspaceScript = 'assets/js/valimex-users.js';
require __DIR__ . '/../Config/Portal_Workspace.php';
