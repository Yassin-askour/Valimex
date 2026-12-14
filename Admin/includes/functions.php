<?php 
function __($key, $translations) {
    return isset($translations[$key]) ? $translations[$key] : $key;
}
function getCurrentPageURL($newLang) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $requestURI = $_SERVER['REQUEST_URI'];
    $urlComponents = parse_url($requestURI);
    parse_str($urlComponents['query'] ?? '', $queryParams);
    $queryParams['lang'] = $newLang;
    $newQueryString = http_build_query($queryParams);
    $newURL = $scheme . $host . $urlComponents['path'] . '?' . $newQueryString;
    return $newURL;
}
$currentURL = getCurrentPageURL('fr');
?>