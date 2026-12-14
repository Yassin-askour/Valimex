<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Public_Account_Recovery.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requestPublicReset($pdo, false);
}
header('Location: ../Forgot_Password', true, 303);
exit;
