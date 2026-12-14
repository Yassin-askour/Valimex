<?php

const VALIMEX_VENDOR_VIEW_COOKIE = 'VALIMEX_VENDOR_VIEW';

function valimexVendorViewRowSignature(int $sellerId): string
{
    return hash_hmac('sha256', (string) $sellerId, valimexFormToken('vendor-view-rows'));
}

function valimexVendorViewIssue(PDO $pdo, int $sellerId, int $adminId): ?string
{
    $token = bin2hex(random_bytes(32));
    $auth = $_SESSION['valimex_auth'];
    $insert = $pdo->prepare("INSERT INTO vendor_account_views
        (admin_id, seller_id, handoff_hash, admin_session_hash, admin_version, seller_version,
            admin_stamp, handoff_until, expires_at)
        SELECT ?, id, UNHEX(?), UNHEX(?), ?, access_version, ?, UNIX_TIMESTAMP() + 60,
            LEAST(UNIX_TIMESTAMP() + 600, ?)
        FROM vendeurs WHERE id = ? AND statut_compte = 'actif' AND setup_pending = 0");
    $insert->execute([$adminId, hash('sha256', $token), hash('sha256', session_id()),
        (int) $auth['version'], $auth['stamp'], (int) $auth['issued'] + 43200, $sellerId]);
    return $insert->rowCount() === 1 ? $token : null;
}

function valimexVendorViewAccount(PDO $pdo, string $condition, int|string $key, bool $lock = false): ?array
{
    // The condition is chosen by the server. Seller and admin identity come from the recorded grant.
    $find = $pdo->prepare("SELECT v.id, v.admin_id, v.seller_id, v.expires_at, s.managed_access,
        s.nom_store, s.nom_complet, s.ville_ramassage AS ville, s.code_vendeur, s.email, s.telephone, s.image_profil
        FROM vendor_account_views v
        JOIN users a ON a.id = v.admin_id AND a.access_version = v.admin_version
            AND BINARY SHA2(a.password, 256) = BINARY v.admin_stamp
        JOIN vendeurs s ON s.id = v.seller_id AND s.access_version = v.seller_version
        WHERE v.ended_at IS NULL AND v.expires_at > UNIX_TIMESTAMP()
            AND a.type = 'Admin' AND a.is_active = 1 AND a.statu = 'Active' AND a.setup_pending = 0
            AND (a.managed_access = 0 OR EXISTS (
                SELECT 1 FROM account_permission_grants g WHERE g.admin_id = a.id AND g.permission_code = 'vendors.open_account'
            ))
            AND s.statut_compte = 'actif' AND s.setup_pending = 0 AND $condition" . ($lock ? ' FOR UPDATE' : ''));
    $find->execute([$key]);
    return $find->fetch(PDO::FETCH_ASSOC) ?: null;
}

function valimexVendorViewRedeem(PDO $pdo, string $token): ?array
{
    require_once __DIR__ . '/Managed_Accounts.php';
    $pdo->beginTransaction();
    try {
        $view = valimexVendorViewAccount($pdo, 'v.handoff_hash = UNHEX(?) AND v.handoff_until > UNIX_TIMESTAMP()
            AND v.opened_at IS NULL', hash('sha256', $token), true);
        if ($view) {
            $update = $pdo->prepare('UPDATE vendor_account_views SET opened_at = UNIX_TIMESTAMP(), handoff_hash = NULL WHERE id = ?');
            $update->execute([$view['id']]);
            valimexAccountEvent($pdo, 'seller', (int) $view['seller_id'], (int) $view['admin_id'], 'vendor_view_opened',
                ['view_id' => (int) $view['id'], 'mode' => 'read_only']);
        }
        $pdo->commit();
        return $view;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function valimexVendorViewStartSession(): void
{
    $cookie = session_get_cookie_params();
    $cookie['domain'] = '';
    session_set_cookie_params($cookie);
    session_name(VALIMEX_VENDOR_VIEW_COOKIE);
    session_start();
}

function valimexVendorViewing(): bool
{
    return !empty($GLOBALS['valimex_vendor_view']);
}

function valimexVendorViewRestore(PDO $pdo): ?array
{
    $id = $_SESSION['vendor_view_id'] ?? 0;
    return $id ? valimexVendorViewAccount($pdo, 'v.id = ? AND v.opened_at IS NOT NULL', (int) $id) : null;
}

function valimexVendorViewEnd(PDO $pdo): void
{
    if (!empty($_SESSION['vendor_view_id'])) {
        $stmt = $pdo->prepare('UPDATE vendor_account_views SET ended_at = UNIX_TIMESTAMP(), handoff_hash = NULL
            WHERE id = ? AND ended_at IS NULL');
        $stmt->execute([(int) $_SESSION['vendor_view_id']]);
    }
}

function valimexVendorViewClearSession(): void
{
    $cookie = session_get_cookie_params();
    $_SESSION = [];
    session_destroy();
    setcookie(VALIMEX_VENDOR_VIEW_COOKIE, '', [
        'expires' => 1, 'path' => $cookie['path'], 'secure' => $cookie['secure'], 'httponly' => true, 'samesite' => 'Lax',
    ]);
}

function valimexRevokeVendorViews(PDO $pdo, int $adminId): void
{
    $pdo->prepare('UPDATE vendor_account_views SET ended_at = UNIX_TIMESTAMP(), handoff_hash = NULL
        WHERE admin_id = ? AND admin_session_hash = UNHEX(?) AND ended_at IS NULL')
        ->execute([$adminId, hash('sha256', session_id())]);
}

function valimexVendorViewFinish(): never
{
    header('Cache-Control: no-store');
    header('Location: ' . Admin_URL_ . 'Vendeurs', true, 303);
    exit;
}
