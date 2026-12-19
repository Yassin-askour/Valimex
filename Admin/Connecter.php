<?php
require __DIR__ . '/Config/config.php';
require_once __DIR__ . '/../Landing_Assets/valimex-auth.php';
session_start();
header('Content-Type: text/html; charset=UTF-8');
publicAuthLogin('administration');
