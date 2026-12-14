<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Public_Auth.php';
session_start();

valimexLogin($pdo, 'courier');
