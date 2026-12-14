<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';

header('Location: ' . Admin_URL_ . 'Reception?ajouter=1');
exit;
