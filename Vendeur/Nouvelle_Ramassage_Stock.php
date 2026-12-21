<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';

$stock = filter_input(INPUT_GET, 'stock', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$query = http_build_query(['type' => 'stock'] + ($stock ? ['stock' => $stock] : []));
header('Location: ' . Vendeur_URL_ . 'Nouvelle_Ramassage_Colis?' . $query . '#pickup-stock-section', true, 303);
exit;
