<?php

const VALIMEX_VENDOR_VIEW_COOKIE = 'VALIMEX_VENDOR_VIEW';

function valimexVendorViewRowSignature(int $sellerId): string
{
    return hash_hmac('sha256', (string) $sellerId, valimexFormToken('vendor-view-rows'));
}

function valimexVendorViewIssue(PDO $pdo, int $sellerId, int $adminId, ?string $returnChannel): ?string
{
    $token = bin2hex(random_bytes(32));
    $auth = $_SESSION['valimex_auth'];
    $insert = $pdo->prepare("INSERT INTO vendor_account_views
        (admin_id, seller_id, handoff_hash, admin_session_hash, admin_version, seller_version,
            admin_stamp, handoff_until, expires_at, operating, return_channel)
        SELECT ?, id, UNHEX(?), UNHEX(?), ?, access_version, ?, UNIX_TIMESTAMP() + 60,
            LEAST(UNIX_TIMESTAMP() + 600, ?), 1, ?
        FROM vendeurs WHERE id = ? AND statut_compte = 'actif' AND setup_pending = 0");
    $insert->execute([$adminId, hash('sha256', $token), hash('sha256', session_id()),
        (int) $auth['version'], $auth['stamp'], (int) $auth['issued'] + 43200, $returnChannel, $sellerId]);
    return $insert->rowCount() === 1 ? $token : null;
}

function valimexVendorViewAccount(PDO $pdo, string $condition, int|string $key, bool $lock = false): ?array
{
    // The condition is chosen by the server. Seller and admin identity come from the recorded grant.
    $find = $pdo->prepare("SELECT v.id, v.admin_id, v.seller_id, v.expires_at, v.return_channel,
        HEX(v.admin_session_hash) AS admin_session_hash, a.name AS admin_name, s.managed_access,
        s.nom_store, s.nom_complet, s.ville_ramassage AS ville, s.code_vendeur, s.email, s.telephone, s.image_profil
        FROM vendor_account_views v
        JOIN users a ON a.id = v.admin_id AND a.access_version = v.admin_version
            AND BINARY SHA2(a.password, 256) = BINARY v.admin_stamp
        JOIN vendeurs s ON s.id = v.seller_id AND s.access_version = v.seller_version
        WHERE v.operating = 1 AND v.ended_at IS NULL AND v.expires_at > UNIX_TIMESTAMP()
            AND a.type = 'Admin' AND a.is_active = 1 AND a.statu = 'Active' AND a.setup_pending = 0
            AND (a.managed_access = 0 OR EXISTS (
                SELECT 1 FROM account_permission_grants g WHERE g.admin_id = a.id AND g.permission_code = 'vendors.impersonate'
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
            $active = $pdo->prepare('SELECT id FROM vendor_account_views WHERE admin_id = ? AND admin_session_hash = UNHEX(?)
                AND operating = 1 AND opened_at IS NOT NULL AND ended_at IS NULL AND expires_at > UNIX_TIMESTAMP() LIMIT 1 FOR UPDATE');
            $active->execute([$view['admin_id'], $view['admin_session_hash']]);
            if ($active->fetchColumn()) {
                throw new DomainException('Fermez la session vendeur déjà ouverte avant d’ouvrir un autre compte.');
            }
            $update = $pdo->prepare('UPDATE vendor_account_views SET opened_at = UNIX_TIMESTAMP(), handoff_hash = NULL WHERE id = ?');
            $update->execute([$view['id']]);
            valimexAccountEvent($pdo, 'seller', (int) $view['seller_id'], (int) $view['admin_id'], 'vendor_view_opened',
                ['view_id' => (int) $view['id'], 'mode' => 'impersonation']);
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
    $cookie['path'] = rtrim((string) parse_url(Vendeur_URL_, PHP_URL_PATH), '/') . '/';
    session_set_cookie_params($cookie);
    session_name(VALIMEX_VENDOR_VIEW_COOKIE);
    session_start();
}

function valimexVendorViewing(): bool
{
    return !empty($GLOBALS['valimex_vendor_view']);
}

function valimexVendorViewFilePermission(mixed $kind): ?string
{
    return match ($kind) {
        'label' => isset($_GET['ramassage_id']) ? 'Detail_Ramassage' : 'Detail_Commande',
        'historique' => 'Detail_Ramassage',
        'rib' => 'Parametre_Paiement',
        'reclamations' => 'Support',
        default => null,
    };
}

function valimexSellerLabelUrl(string $format, array $query): string
{
    if (valimexVendorViewing()) {
        $query = ['kind' => 'label', 'format' => $format] + $query;
        return Vendeur_URL_ . 'operations/Get/Impersonation_File?' . http_build_query($query);
    }
    return Cdn_URL_ . 'PDF/' . $format . '?' . http_build_query($query);
}

function valimexSellerPrivateDocPrefix(string $kind): string
{
    return valimexVendorViewing()
        ? Vendeur_URL_ . 'operations/Get/Impersonation_File?kind=' . $kind . '&name='
        : Cdn_URL_ . 'doc/' . $kind . '/';
}

function valimexVendorViewRestore(PDO $pdo): ?array
{
    $id = $_SESSION['vendor_view_id'] ?? 0;
    return $id ? valimexVendorViewAccount($pdo, 'v.id = ? AND v.opened_at IS NOT NULL', (int) $id) : null;
}

function valimexVendorViewEnd(PDO $pdo): ?string
{
    $id = (int) ($_SESSION['vendor_view_id'] ?? 0);
    if (!$id) return null;
    require_once __DIR__ . '/Managed_Accounts.php';
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare('SELECT admin_id, seller_id, return_channel, ended_at FROM vendor_account_views WHERE id = ? FOR UPDATE');
        $find->execute([$id]);
        $view = $find->fetch(PDO::FETCH_ASSOC);
        if ($view && $view['ended_at'] === null) {
            $pdo->prepare('UPDATE vendor_account_views SET ended_at = LEAST(UNIX_TIMESTAMP(), expires_at),
                handoff_hash = NULL WHERE id = ?')->execute([$id]);
            valimexAccountEvent($pdo, 'seller', (int) $view['seller_id'], (int) $view['admin_id'], 'vendor_view_ended', ['view_id' => $id]);
        }
        $pdo->commit();
        return $view['return_channel'] ?? null;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function valimexVendorViewAuthorizeRequest(PDO $pdo, array $view, string $route): void
{
    if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD', 'OPTIONS'], true)) return;
    $token = $_SERVER['HTTP_X_VALIMEX_VENDOR_VIEW'] ?? $_POST['_vendor_view'] ?? '';
    if (!is_string($token) || !hash_equals(valimexFormToken('vendor-view-action'), $token)) valimexDenyAccess();
    require_once __DIR__ . '/Managed_Accounts.php';
    valimexAccountEvent($pdo, 'seller', (int) $view['seller_id'], (int) $view['admin_id'], 'vendor_view_action', [
        'view_id' => (int) $view['id'], 'route' => $route, 'method' => $_SERVER['REQUEST_METHOD'],
    ]);
}

function valimexVendorViewClearSession(): void
{
    $cookie = session_get_cookie_params();
    $_SESSION = [];
    session_destroy();
    foreach (array_unique([$cookie['path'], '/']) as $path) {
        setcookie(VALIMEX_VENDOR_VIEW_COOKIE, '', [
            'expires' => 1, 'path' => $path, 'secure' => $cookie['secure'], 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
}

function valimexRevokeVendorViews(PDO $pdo, int $adminId): void
{
    $pdo->prepare('UPDATE vendor_account_views SET ended_at = LEAST(UNIX_TIMESTAMP(), expires_at), handoff_hash = NULL
        WHERE admin_id = ? AND admin_session_hash = UNHEX(?) AND ended_at IS NULL')
        ->execute([$adminId, hash('sha256', session_id())]);
}

function valimexVendorViewFinish(): never
{
    header('Cache-Control: no-store');
    header('Location: ' . Admin_URL_ . 'Vendeurs', true, 303);
    exit;
}

function valimexVendorViewError(int $status, string $message, string $stage, ?Throwable $error = null): never
{
    $incident = null;
    if ($error !== null) {
        $incident = bin2hex(random_bytes(6));
        $sqlState = $error instanceof PDOException ? ($error->errorInfo[0] ?? $error->getCode()) : '';
        $driverCode = $error instanceof PDOException ? (int) ($error->errorInfo[1] ?? 0) : 0;
        $sqlState = preg_match('/^[A-Z0-9]{5}$/D', (string) $sqlState) ? $sqlState : '-';
        error_log("VALIMEX vendor impersonation [$incident] $stage " . get_class($error)
            . ' at ' . basename($error->getFile()) . ':' . $error->getLine()
            . " SQLSTATE=$sqlState driver=$driverCode");

        $message = match (true) {
            in_array($sqlState, ['42S02', '42S22'], true) => 'La base de données doit être mise à jour pour ouvrir les comptes vendeurs. Contactez le support VALIMEX.',
            in_array($driverCode, [1142, 1143], true) => 'La base de données refuse l’accès nécessaire à l’ouverture des comptes vendeurs. Contactez le support VALIMEX.',
            default => $message,
        };
    }

    http_response_code($status);
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
    ?>
    <!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ouverture du compte vendeur — VALIMEX</title>
    <main>
        <h1>Impossible d’ouvrir le compte vendeur</h1>
        <p><?= parcelText($message) ?></p>
        <?php if ($incident !== null): ?><p>Référence à communiquer au support&nbsp;: <?= parcelText($incident) ?></p><?php endif; ?>
        <a href="<?= parcelText(Admin_URL_ . 'Vendeurs') ?>">Retour à la liste des vendeurs</a>
    </main></html>
    <?php
    exit;
}

function valimexVendorViewReturnTab(?string $channel): never
{
    if ($channel === null) valimexVendorViewFinish();
    $nonce = base64_encode(random_bytes(18));
    $action = parcelText(Admin_URL_ . 'operations/Vendor_View_Return');
    header('Cache-Control: no-store');
    header('Referrer-Policy: origin');
    header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; form-action " . valimexOrigin(Admin_URL_)
        . "; frame-ancestors 'none'; base-uri 'none'");
    ?><!doctype html><html lang="fr"><meta charset="utf-8"><title>Retour à l’administration</title>
    <form id="return" method="post" action="<?= $action ?>">
        <input type="hidden" name="return_channel" value="<?= parcelText($channel) ?>">
        <button>Retour à l’administration</button>
    </form>
    <script nonce="<?= $nonce ?>">document.getElementById('return').requestSubmit();</script>
    <?php
    exit;
}
