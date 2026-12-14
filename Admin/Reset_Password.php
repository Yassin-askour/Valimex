<?php
require __DIR__ . '/Config/config.php';
require_once __DIR__ . '/../Config/Public_Account_Recovery.php';
require_once __DIR__ . '/../Landing_Assets/valimex-auth.php';
session_start();

publicAuthReset('admin', handlePublicReset($pdo, 'admin'));
