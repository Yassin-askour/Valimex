<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Locations.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Parcel_Status.php';
require_once __DIR__ . '/Portal_Urls.php';

setlocale(LC_TIME, 'fr_FR.UTF-8');

$runtimeConfigFile = dirname(__DIR__, 2) . '/valimex-runtime/database.json';
$runtimeConfigContents = is_file($runtimeConfigFile) ? @file_get_contents($runtimeConfigFile) : false;
$runtimeConfig = $runtimeConfigContents === false ? null : json_decode($runtimeConfigContents, true);
$runtimeWebsiteBase = is_array($runtimeConfig) && is_string($runtimeConfig['Website'] ?? null)
    && $runtimeConfig['Website'] !== '' ? $runtimeConfig['Website'] : 'http://localhost/';
$websiteBase = rtrim(getenv('VALIMEX_BASE_URL') ?: $runtimeWebsiteBase, '/') . '/';
$portalBases = valimexPortalBases($websiteBase);
$cdnBase = rtrim(getenv('VALIMEX_CDN_URL') ?: $websiteBase . 'Cdn/', '/') . '/';
define('Website_URL_', $websiteBase);
define('Livreur_URL_', $portalBases['courier']);
define('Vendeur_URL_', $portalBases['seller']);
define('Admin_URL_', $portalBases['admin']);
define('Cdn_URL_', $cdnBase);
define('Cdn_Path_', dirname(__DIR__) . '/Cdn/');
valimexConfigureHttpSecurity();

try {
    $localHosts = ['localhost', '127.0.0.1', '::1', '[::1]'];
    $baseHost = parse_url(Website_URL_, PHP_URL_HOST);
    $production = getenv('VALIMEX_APP_ENV') === 'production' || !in_array($baseHost, $localHosts, true);
    $valimexDatabase = valimexDatabaseSettings(!$production && PHP_SAPI !== 'cli');
    if (valimexOrigin(Admin_URL_) === null || valimexOrigin(Livreur_URL_) === null || valimexOrigin(Vendeur_URL_) === null
        || parse_url(Admin_URL_, PHP_URL_QUERY) !== null || parse_url(Admin_URL_, PHP_URL_FRAGMENT) !== null
        || parse_url(Livreur_URL_, PHP_URL_QUERY) !== null || parse_url(Livreur_URL_, PHP_URL_FRAGMENT) !== null
        || parse_url(Vendeur_URL_, PHP_URL_QUERY) !== null || parse_url(Vendeur_URL_, PHP_URL_FRAGMENT) !== null) {
        throw new InvalidArgumentException('Invalid portal URL.');
    }
    if ($production && (parse_url(Website_URL_, PHP_URL_SCHEME) !== 'https'
        || parse_url(Admin_URL_, PHP_URL_SCHEME) !== 'https' || parse_url(Livreur_URL_, PHP_URL_SCHEME) !== 'https'
        || parse_url(Vendeur_URL_, PHP_URL_SCHEME) !== 'https'
        || strtolower($valimexDatabase['user']) === 'root' || $valimexDatabase['password'] === '')) {
        throw new InvalidArgumentException('Production requires HTTPS and a dedicated database account.');
    }
    if (strtolower($valimexDatabase['user']) === 'root' && !in_array($valimexDatabase['host'], $localHosts, true)) {
        throw new InvalidArgumentException('The development administrator is limited to a loopback database.');
    }
    $pdo = valimexPdo($valimexDatabase);
    if (PHP_SAPI !== 'cli') {
        $pdo->exec('SET @parcel_http = 1');
    }
    define('VALIMEX_AUTH_SCOPE', hash('sha256', $valimexDatabase['host'] . ':' . $valimexDatabase['port'] . '/' . $valimexDatabase['name']));
} catch (PDOException | InvalidArgumentException | JsonException $error) {
    error_log('VALIMEX database connection failed [' . get_class($error) . ']: ' . $error->getMessage());
    http_response_code(503);
    exit('La base de données VALIMEX est momentanément indisponible.');
}
