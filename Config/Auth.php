<?php
require_once __DIR__ . '/Portal_Permissions.php';

function valimexConfigureHttpSecurity(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }
    ini_set('display_errors', '0');
    ini_set('zend.exception_ignore_args', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off'
                || parse_url(Website_URL_, PHP_URL_SCHEME) === 'https',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    header('X-Content-Type-Options: nosniff');
}

function valimexSetRole(string $role, string $passwordHash): void
{
    session_regenerate_id(true);
    $_SESSION = ['valimex_auth' => [
        'scope' => VALIMEX_AUTH_SCOPE,
        'role' => $role,
        'stamp' => hash('sha256', $passwordHash),
        'issued' => time(),
        'last_seen' => time(),
    ]];
}

function valimexHasRole(string $role): bool
{
    global $pdo;
    $auth = $_SESSION['valimex_auth'] ?? [];
    $id = $_SESSION['user_id'] ?? null;
    if (!$id || ($auth['scope'] ?? null) !== VALIMEX_AUTH_SCOPE || ($auth['role'] ?? null) !== $role) {
        return false;
    }
    $now = time();
    if (empty($auth['stamp']) || $now - ($auth['last_seen'] ?? 0) > 1800 || $now - ($auth['issued'] ?? 0) > 43200) {
        unset($_SESSION['valimex_auth']);
        return false;
    }
    $sql = match ($role) {
        'seller' => "SELECT password AS credential, managed_access, access_version FROM vendeurs WHERE id = ? AND setup_pending = 0 AND statut_compte = 'actif'",
        'courier' => "SELECT mot_de_passe AS credential, managed_access, access_version FROM livreurs WHERE id = ? AND setup_pending = 0 AND statut = 'Active'",
        'admin' => "SELECT password AS credential, managed_access, access_version FROM users WHERE id = ? AND setup_pending = 0 AND type = 'Admin' AND is_active = 1 AND statu = 'Active'",
        default => null,
    };
    if ($sql === null) {
        return false;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$account || (int) $account['access_version'] !== (int) ($auth['version'] ?? 0)
        || !hash_equals($auth['stamp'], hash('sha256', $account['credential']))) {
        unset($_SESSION['valimex_auth']);
        return false;
    }
    $GLOBALS['valimex_access_managed'][$role] = (bool) $account['managed_access'];
    if (valimexManagedAccess($role) && PHP_SAPI !== 'cli') {
        $script = valimexCurrentScript();
        if (strncasecmp($script, 'Cdn/', 4) === 0) {
            valimexDenyAccess();
        }
        valimexEnforcePortalAccess($role);
    }
    $_SESSION['valimex_auth']['last_seen'] = $now;
    return true;
}

function valimexFormToken(string $purpose): string
{
    return $_SESSION['valimex_forms'][$purpose] ??= bin2hex(random_bytes(32));
}

function valimexFormTokenField(string $purpose): string
{
    return '<input type="hidden" name="auth_csrf" value="' . valimexFormToken($purpose) . '">';
}

function valimexRequireFormToken(string $purpose): void
{
    $expected = $_SESSION['valimex_forms'][$purpose] ?? '';
    $sent = $_POST['auth_csrf'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $expected === '' || !is_string($sent) || !hash_equals($expected, $sent)) {
        http_response_code(403);
        exit('La session du formulaire a expiré. Rechargez la page et réessayez.');
    }
}

function valimexOrigin(string $value): ?string
{
    $url = parse_url($value);
    if (!$url || !isset($url['scheme'], $url['host']) || isset($url['user']) || isset($url['pass'])) {
        return null;
    }
    $scheme = strtolower($url['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }
    return $scheme . '://' . strtolower($url['host']) . ':' . ($url['port'] ?? ($scheme === 'https' ? 443 : 80));
}

function valimexSameOrigin(string $value, ?string $base = null): bool
{
    $origin = valimexOrigin($base ?? Website_URL_);
    return $origin !== null && valimexOrigin($value) === $origin;
}

function valimexRequirePortalRequest(?string $base = null): void
{
    header('Cache-Control: no-store');
    if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }
    $source = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? null;
    if ($source !== null ? valimexSameOrigin($source, $base) : ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'same-origin') {
        return;
    }
    http_response_code(403);
    exit('Cette requête doit provenir de votre espace VALIMEX.');
}

function valimexPortalReturn(string $base): string
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $prefix = parse_url($base, PHP_URL_PATH);
    $path = parse_url($referer, PHP_URL_PATH);
    if (valimexSameOrigin($referer, $base) && is_string($path) && is_string($prefix)
        && strncasecmp($path, $prefix, strlen($prefix)) === 0 && !str_contains($path, '\\')) {
        return $referer;
    }
    return $base . 'dashboard';
}

function valimexPostText(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function valimexSafeError(Throwable $error): string
{
    if ($error instanceof DomainException) {
        return $error->getMessage();
    }
    error_log('VALIMEX ' . get_class($error) . ' in ' . basename($error->getFile()) . ':' . $error->getLine());
    return 'L’opération a échoué. Veuillez réessayer.';
}

function valimexNewPasswordValid(string $password): bool
{
    return strlen($password) >= 8 && strlen($password) <= 72 && !str_contains($password, "\0");
}

function valimexChangePassword(PDO $pdo, string $role, int $id, string $current, string $new): bool
{
    [$table, $column] = match ($role) {
        'seller' => ['vendeurs', 'password'],
        'courier' => ['livreurs', 'mot_de_passe'],
        'admin' => ['users', 'password'],
    };
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare("SELECT $column FROM $table WHERE id = ? FOR UPDATE");
        $find->execute([$id]);
        $hash = $find->fetchColumn();
        if (!is_string($hash) || !password_verify($current, $hash)) {
            $pdo->rollBack();
            return false;
        }
        $replacement = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE $table SET $column = ?, reset_code = NULL WHERE id = ?")->execute([$replacement, $id]);
        if ($role !== 'admin') {
            $pdo->prepare('DELETE FROM auth_password_resets WHERE account_role = ? AND account_id = ?')
                ->execute([$role, $id]);
        }
        $pdo->commit();
        session_regenerate_id(true);
        $_SESSION['valimex_auth']['stamp'] = hash('sha256', $replacement);
        return true;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function valimexRateWindow(PDO $pdo, string $bucket, int $limit, int $seconds): bool
{
    $stamp = intdiv(time(), $seconds) * $seconds;
    $stmt = $pdo->prepare('INSERT INTO auth_rate_windows (bucket, window_start, attempts)
        VALUES (UNHEX(?), ?, LAST_INSERT_ID(1))
        ON DUPLICATE KEY UPDATE attempts = LAST_INSERT_ID(LEAST(attempts + 1, 65535))');
    $stmt->execute([hash('sha256', $bucket), $stamp]);
    return (int) $pdo->query('SELECT LAST_INSERT_ID()')->fetchColumn() <= $limit;
}

function valimexRateAllowed(PDO $pdo, string $operation, string $account = '', int $perIp = 20, int $perAccount = 8): bool
{
    if (random_int(1, 100) === 1) {
        $cleanup = $pdo->prepare('DELETE FROM auth_rate_windows WHERE window_start < ? LIMIT 500');
        $cleanup->execute([time() - 86400]);
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return valimexRateWindow($pdo, "$operation:ip:$ip", $perIp, 900)
        && ($account === '' || valimexRateWindow($pdo, "$operation:account:" . mb_strtolower($account), $perAccount, 900));
}

function valimexLogout(?string $adminBase = null): void
{
    $destination = $adminBase === null ? '../../' : $adminBase . 'Connecter';
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        header('Cache-Control: no-store');
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
            . '<title>Se déconnecter — VALIMEX</title>';
        require __DIR__ . '/Favicon_Head.php';
        $action = $adminBase === null ? '' : ' action="' . htmlspecialchars($adminBase . 'operations/logout', ENT_QUOTES, 'UTF-8') . '"';
        $returnLabel = $adminBase === null ? 'Retour à l’accueil' : 'Revenir à la connexion';
        echo '</head><body><main><h1>Se déconnecter</h1><form method="post"' . $action . '>'
            . valimexFormTokenField('logout') . '<button>Confirmer la déconnexion</button></form>'
            . '<p><a href="' . htmlspecialchars($destination, ENT_QUOTES, 'UTF-8') . '">' . $returnLabel . '</a></p></main></body></html>';
        exit;
    }
    valimexRequireFormToken('logout');
    if (($_SESSION['valimex_auth']['role'] ?? '') === 'admin') {
        require_once __DIR__ . '/Vendor_View.php';
        try {
            valimexRevokeVendorViews($GLOBALS['pdo'], (int) $_SESSION['user_id']);
        } catch (PDOException $error) {
            error_log('VALIMEX vendor view revocation unavailable: ' . $error->getCode());
        }
    }
    $cookie = session_get_cookie_params();
    $_SESSION = [];
    session_destroy();
    foreach ([session_name(), 'vendeur_id', 'id'] as $name) {
        setcookie($name, '', [
            'expires' => 1, 'path' => '/', 'secure' => $cookie['secure'], 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    header('Location: ' . $destination, true, 303);
    exit;
}

