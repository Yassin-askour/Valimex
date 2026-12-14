<?php
$valimexFaviconPath = (defined('Cdn_URL_') ? Cdn_URL_ : rtrim(getenv('VALIMEX_BASE_URL') ?: '', '/') . '/Cdn/')
    . 'assets/img/favicon/valimex-v';
$valimexFaviconPath = htmlspecialchars($valimexFaviconPath, ENT_QUOTES, 'UTF-8');
?>
<link rel="icon" href="<?= $valimexFaviconPath ?>.ico" type="image/x-icon" sizes="16x16 32x32 48x48">
<link rel="icon" href="<?= $valimexFaviconPath ?>-16.png" type="image/png" sizes="16x16">
<link rel="icon" href="<?= $valimexFaviconPath ?>-32.png" type="image/png" sizes="32x32">
<link rel="icon" href="<?= $valimexFaviconPath ?>.svg" type="image/svg+xml" sizes="any">
