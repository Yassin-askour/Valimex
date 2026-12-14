<?php

const VALIMEX_PRODUCTION_DOMAIN = 'valimeex.com';

function valimexIsProductionHost(string $websiteBase): bool
{
    $siteHost = parse_url(getenv('VALIMEX_BASE_URL') ?: $websiteBase, PHP_URL_HOST);
    $requestHost = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);

    foreach ([$siteHost, $requestHost] as $host) {
        $host = strtolower(rtrim((string) $host, '.'));
        if ($host === VALIMEX_PRODUCTION_DOMAIN || str_ends_with($host, '.' . VALIMEX_PRODUCTION_DOMAIN)) {
            return true;
        }
    }

    return false;
}

function valimexAdminBase(string $websiteBase): string
{
    $configured = getenv('VALIMEX_ADMIN_URL');
    if ($configured !== false && trim($configured) !== '') {
        return rtrim(trim($configured), '/') . '/';
    }

    if (valimexIsProductionHost($websiteBase)) {
        // Use the deployment's fixed Admin origin, never a URL assembled from the request host.
        return 'https://admin.' . VALIMEX_PRODUCTION_DOMAIN . '/';
    }

    return $websiteBase . 'Admin/';
}

function valimexPortalBases(string $websiteBase, string $sellerDirectory = 'Vendeur'): array
{
    $production = valimexIsProductionHost($websiteBase);
    $courierOverride = trim((string) (getenv('VALIMEX_COURIER_URL') ?: ''));
    $sellerOverride = trim((string) (getenv('VALIMEX_VENDOR_URL') ?: ''));
    $courierBase = $production
        ? 'https://livreur.' . VALIMEX_PRODUCTION_DOMAIN . '/'
        : ($courierOverride ?: $websiteBase . 'Livreur/');
    $sellerBase = $production
        ? 'https://vendeur.' . VALIMEX_PRODUCTION_DOMAIN . '/'
        : ($sellerOverride ?: $websiteBase . $sellerDirectory . '/');

    return [
        'admin' => valimexAdminBase($websiteBase),
        'courier' => rtrim($courierBase, '/') . '/',
        'seller' => rtrim($sellerBase, '/') . '/',
    ];
}
