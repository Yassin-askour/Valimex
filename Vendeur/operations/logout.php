<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Vendor_View.php';
if (!empty($_COOKIE[VALIMEX_VENDOR_VIEW_COOKIE])) {
    header('Location: ' . Vendeur_URL_ . 'dashboard#vendor-view-banner', true, 303);
    exit;
}
session_start();

valimexLogout();
