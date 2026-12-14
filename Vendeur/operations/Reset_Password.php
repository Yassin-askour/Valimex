<?php
if (!isset($pdo)) {
    header('Location: ../Forgot_Password', true, 303);
    exit;
}
require_once __DIR__ . '/../../Config/Public_Account_Recovery.php';
$resetClaimed = handlePublicReset($pdo, false);
