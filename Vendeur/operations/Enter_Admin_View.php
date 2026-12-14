<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Vendor_View.php';

header('Cache-Control: no-store');
$handoff = valimexPostText('handoff');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valimexSameOrigin($_SERVER['HTTP_ORIGIN'] ?? '', Admin_URL_)
    || !preg_match('/^[a-f0-9]{64}$/D', $handoff)) {
    valimexVendorViewError(403, 'Ouvrez le compte vendeur depuis la liste des vendeurs de votre espace Admin.', 'validate-handoff');
}
$stage = 'restore-vendor-session';
try {
    if (!empty($_COOKIE[VALIMEX_VENDOR_VIEW_COOKIE])) {
        valimexVendorViewStartSession();
        if (valimexVendorViewRestore($pdo)) {
            throw new DomainException('Fermez la session vendeur déjà ouverte dans ce navigateur avant d’ouvrir un autre compte.');
        }
    }
    $stage = 'redeem-handoff';
    $view = valimexVendorViewRedeem($pdo, $handoff);
    if (!$view) {
        valimexVendorViewError(403, 'Cette demande a expiré ou n’est plus autorisée. Relancez l’action depuis la liste des vendeurs.', $stage);
    }
    $stage = 'start-vendor-session';
    if (session_status() === PHP_SESSION_NONE) valimexVendorViewStartSession();
    valimexVendorViewEnd($pdo);
    if (!session_regenerate_id(true)) throw new RuntimeException('Could not initialize vendor view session.');
    $_SESSION = ['vendor_view_id' => (int) $view['id']];
    session_write_close();
} catch (DomainException $error) {
    valimexVendorViewError(409, $error->getMessage(), $stage);
} catch (Throwable $error) {
    valimexVendorViewError(503, 'Le serveur Vendeur n’a pas pu démarrer la session temporaire. Réessayez depuis l’espace Admin.', $stage, $error);
}
header('Location: ' . Vendeur_URL_ . 'dashboard', true, 303);
