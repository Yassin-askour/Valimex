<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../../Config/Parcel_Picker_HTTP.php';

parcelPickerStore($pdo, 'admin', $Prev_Page);
