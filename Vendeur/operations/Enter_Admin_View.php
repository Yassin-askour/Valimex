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
    $view = valimexVendorViewRedeem($pdo, $handoff);
    if (!$view) valimexDenyAccess();
    valimexVendorViewStartSession();
    valimexVendorViewEnd($pdo);
    if (!session_regenerate_id(true)) throw new RuntimeException('Could not initialize vendor view session.');
    $_SESSION = ['vendor_view_id' => (int) $view['id']];
    session_write_close();
} catch (Throwable $error) {
    http_response_code(503);
    exit(valimexSafeError($error));
}
header('Location: ' . Vendeur_URL_ . 'dashboard', true, 303);
