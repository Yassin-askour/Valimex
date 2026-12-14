<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Vendor_View.php';

if (empty($_COOKIE[VALIMEX_VENDOR_VIEW_COOKIE])) valimexDenyAccess();
valimexVendorViewStartSession();
valimexRequirePortalRequest(Vendeur_URL_);
valimexRequireFormToken('leave-admin-vendor-view');
try {
    valimexVendorViewEnd($pdo);
} catch (PDOException $error) {
    error_log('VALIMEX vendor view close failed: ' . $error->getCode());
}
valimexVendorViewClearSession();
valimexVendorViewFinish();
