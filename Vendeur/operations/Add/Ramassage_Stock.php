<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../includes/Parcel_Pickup_Submit.php';

sellerPickupSubmit($pdo, (int) $user_id, $nom_store, false);
