<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Vendor_View.php';

if (empty($_COOKIE[VALIMEX_VENDOR_VIEW_COOKIE])) valimexDenyAccess();
valimexVendorViewStartSession();
valimexRequirePortalRequest(Vendeur_URL_);
valimexRequireFormToken('leave-admin-vendor-view');
try {
    $channel = valimexVendorViewEnd($pdo);
} catch (PDOException $error) {
    error_log('VALIMEX vendor view close failed: ' . $error->getCode());
    http_response_code(503);
    exit('La session vendeur n’a pas pu être fermée. Réessayez depuis le tableau de bord.');
}
valimexVendorViewClearSession();
valimexVendorViewReturnTab($channel);
