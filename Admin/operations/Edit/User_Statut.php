<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

header('Location: ' . Admin_URL_ . 'Utilisateurs', true, 303);
exit;
