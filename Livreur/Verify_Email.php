<?php
require __DIR__ . '/Config/config.php';
require_once __DIR__ . '/../Landing_Assets/valimex-auth.php';
session_start();
header('Cache-Control: no-store');
publicAuthVerification('livreur');
