<?php
require __DIR__ . '/../../Config/config.php';
$adminUsesPageFlash = true;
require __DIR__ . '/../verify.php';

$_GET['kind'] = 'auto-entrepreneur';
$adminCourierDocument = true;
require __DIR__ . '/../../../Cdn/Private_Document.php';
