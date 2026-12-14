<?php
require __DIR__ . '/Config/config.php';
session_start();
header('Location: ' . (valimexHasRole('seller') ? 'dashboard' : 'Connecter'));
exit();
?>
