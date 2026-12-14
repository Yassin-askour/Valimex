<?php
require __DIR__ . '/Config/config.php';
require_once __DIR__ . '/../Config/Vendor_View.php';
if (!empty($_COOKIE[VALIMEX_VENDOR_VIEW_COOKIE])) {
    header('Location: dashboard');
    exit;
}
session_start();
header('Location: ' . (valimexHasRole('seller') ? 'dashboard' : 'Connecter'));
exit();
?>
