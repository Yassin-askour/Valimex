<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Vendor_View.php';

header('Cache-Control: no-store');
$handoff = valimexPostText('handoff');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valimexSameOrigin($_SERVER['HTTP_ORIGIN'] ?? '', Admin_URL_)
    || !preg_match('/^[a-f0-9]{64}$/D', $handoff)) {
    valimexDenyAccess();
}
try {
    if (!empty($_COOKIE[VALIMEX_VENDOR_VIEW_COOKIE])) {
        valimexVendorViewStartSession();
        if (valimexVendorViewRestore($pdo)) {
            throw new DomainException('Fermez la session vendeur déjà ouverte dans ce navigateur avant d’ouvrir un autre compte.');
        }
    }
    $view = valimexVendorViewRedeem($pdo, $handoff);
    if (!$view) valimexDenyAccess();
    if (session_status() === PHP_SESSION_NONE) valimexVendorViewStartSession();
    valimexVendorViewEnd($pdo);
    if (!session_regenerate_id(true)) throw new RuntimeException('Could not initialize vendor view session.');
    $_SESSION = ['vendor_view_id' => (int) $view['id']];
    session_write_close();
} catch (DomainException $error) {
    http_response_code(409);
    exit($error->getMessage());
} catch (Throwable $error) {
    http_response_code(503);
    exit(valimexSafeError($error));
}
header('Location: ' . Vendeur_URL_ . 'dashboard', true, 303);
