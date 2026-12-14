<?php
require __DIR__ . '/../Config/config.php';
session_start();

valimexLogout(valimexSameOrigin(Admin_URL_) ? null : Admin_URL_);
