<?php
require "../../Config/config.php";
require '../verify.php';

if (isset($_POST['code'])) {
    
    $code = trim($_POST['code']);
    $code = preg_replace('/\s+/', '', $code);

    $url = "https://api.forcelog.ma/customer/Parcels/GetParcel?Code=" . urlencode($code);
    $headers = [
        "X-API-Key: 44159afa96302247a4e6df73d385e707",
        "Accept: application/json"
    ];


    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        echo "cURL Error: " . curl_error($ch);
    }

    curl_close($ch);

    // Debug: عرض الرد الخام من Forcelog
    echo "<pre>Raw Response:\n |" . $code . "|\n";
    var_dump($response);
    echo "</pre>";

    // نحاول نفكو JSON
    $data = json_decode($response, true);

    echo "<pre>Decoded JSON:\n";
    var_dump($data);
    echo "</pre>";
}
