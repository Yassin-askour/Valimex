<?php
require "../../Config/config.php";
require '../verify.php';

header("Content-Type: application/json");

if (isset($_GET["Livreur"])) {
    $livreur_id = $_GET["Livreur"];

    try {
        // استخدام الاتصال PDO (المتغير $pdo)
        $stmt = $pdo->prepare("SELECT * FROM active_legacy_parcels WHERE livreur_id = ?");
        $stmt->execute([$livreur_id]);
        $colis = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($colis);  // إرسال البيانات بصيغة JSON
    } catch (PDOException $e) {
        echo json_encode(["error" => "Database error: " . valimexSafeError($e)]);
    }
} else {
    echo json_encode(["error" => "Livreur parameter is missing"]);
}
?>
