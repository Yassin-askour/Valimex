<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

header('Location: ' . Livreur_URL_ . 'Parametre_Paiement', true, 303);
exit;
