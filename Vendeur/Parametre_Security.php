<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';

header('Location: ' . Vendeur_URL_ . 'Parametre_Account#mot-de-passe', true, 303);
exit;
