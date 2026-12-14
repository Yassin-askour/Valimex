<?php
require __DIR__ . '/../Config/config.php';
require __DIR__ . '/verify.php';
require_once __DIR__ . '/../../Config/Vendor_View.php';

valimexRequireFormToken('admin-vendor-view');
if (!valimexCanRoute('admin', 'operations/Open_Vendor_Account', 'POST')) valimexDenyAccess();
$sellerId = valimexLocationId($_POST['seller_id'] ?? null);
$signature = valimexPostText('seller_signature');
$returnChannel = valimexPostText('return_channel');
if ($returnChannel !== '' && !preg_match('/^[a-f0-9]{32}$/D', $returnChannel)) {
    valimexVendorViewError(400, 'Le nouvel onglet n’a pas pu être associé à votre session. Relancez l’action depuis la liste des vendeurs.', 'start');
}
if (!$sellerId || !hash_equals(valimexVendorViewRowSignature($sellerId), $signature)) {
    valimexVendorViewError(403, 'La sélection du vendeur n’est plus valide. Rechargez la liste des vendeurs et réessayez.', 'start');
}

$stage = 'rate-limit';
try {
    if (!valimexRateWindow($pdo, 'vendor-view-admin:' . $user_id, 20, 300)) {
        valimexVendorViewError(429, 'Trop de demandes. Veuillez réessayer dans quelques minutes.', $stage);
    }
    $stage = 'issue-handoff';
    $handoff = valimexVendorViewIssue($pdo, $sellerId, (int) $user_id, $returnChannel ?: null);
    if (!$handoff) {
        valimexVendorViewError(409, 'Le compte vendeur est indisponible. Vérifiez qu’il est actif et que sa configuration est terminée.', $stage);
    }
} catch (Throwable $error) {
    valimexVendorViewError(503, 'Le serveur Admin n’a pas pu préparer la session vendeur. Réessayez puis contactez le support si le problème persiste.', $stage, $error);
}
session_write_close();

$nonce = base64_encode(random_bytes(18));
$vendorOrigin = valimexOrigin(Vendeur_URL_);
header('Cache-Control: no-store');
header('Referrer-Policy: origin');
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; form-action $vendorOrigin; frame-ancestors 'none'; base-uri 'none'");
?>
<!doctype html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ouvrir le compte vendeur — VALIMEX</title></head>
<body>
<main>
    <h1>Ouvrir le compte vendeur</h1>
    <form method="post" action="<?= parcelText(Vendeur_URL_ . 'operations/Enter_Admin_View') ?>" id="vendor-view-handoff">
        <input type="hidden" name="handoff" value="<?= parcelText($handoff) ?>">
        <button type="submit">Continuer vers le tableau de bord</button>
    </form>
    <p><a href="<?= parcelText(Admin_URL_ . 'Vendeurs') ?>">Retour à la liste des vendeurs</a></p>
</main>
<script nonce="<?= parcelText($nonce) ?>">document.getElementById('vendor-view-handoff').requestSubmit();</script>
</body>
</html>
