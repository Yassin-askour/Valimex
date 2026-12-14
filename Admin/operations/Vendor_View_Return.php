<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Vendor_View.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valimexSameOrigin($_SERVER['HTTP_ORIGIN'] ?? '', Vendeur_URL_)) {
    valimexDenyAccess();
}
session_start();
if (!valimexHasRole('admin')) valimexVendorViewFinish();
$channel = valimexPostText('return_channel');
if (!preg_match('/^[a-f0-9]{32}$/D', $channel)) valimexVendorViewFinish();
$find = $pdo->prepare('SELECT 1 FROM vendor_account_views WHERE admin_id = ? AND admin_session_hash = UNHEX(?)
    AND return_channel = ? AND opened_at IS NOT NULL AND ended_at IS NOT NULL');
$find->execute([(int) $_SESSION['user_id'], hash('sha256', session_id()), $channel]);
if (!$find->fetchColumn()) valimexVendorViewFinish();
session_write_close();

$nonce = base64_encode(random_bytes(18));
$destination = Admin_URL_ . 'Vendeurs';
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; frame-ancestors 'none'; base-uri 'none'");
?><!doctype html><html lang="fr"><meta charset="utf-8"><title>Session vendeur fermée</title>
<p>La session vendeur est fermée.</p>
<a href="<?= parcelText($destination) ?>">Retour à la liste des vendeurs</a>
<script nonce="<?= $nonce ?>">
    const destination = <?= json_encode($destination, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
    if ('BroadcastChannel' in window) {
        const channel = new BroadcastChannel('valimex-vendor-' + <?= json_encode($channel, JSON_THROW_ON_ERROR) ?>);
        channel.postMessage('ended');
        setTimeout(() => location.replace(destination), 450);
    } else {
        location.replace(destination);
    }
</script>
