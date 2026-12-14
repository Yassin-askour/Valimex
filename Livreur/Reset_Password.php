<?php
require __DIR__ . '/Config/config.php';
require_once __DIR__ . '/../Landing_Assets/valimex-auth.php';
session_start();
require __DIR__ . '/operations/Reset_Password.php';
publicAuthReset('livreur', $resetClaimed);
