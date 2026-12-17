<?php
require "../../Config/config.php";
require '../verify.php';

header("Content-Type: application/json");

if (isset($_GET["bon_livraison"])) {
    $bon_livraison = $_GET["bon_livraison"];
    $query = "SELECT bon_livraison_colis_list FROM bon WHERE bon_livraison = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$bon_livraison]);
    $affectation = $stmt->fetch(PDO::FETCH_ASSOC);

    $ColisIds = explode(",", $affectation["bon_livraison_colis_list"]); // تحويل النص إلى مصفوفة بناءً على الفواصل
    $ColisIds = array_map('trim', $ColisIds); // إزالة أي مسافات زائدة
    try {
        // تحضير الاستعلام بشكل آمن
        $placeholders = implode(',', array_fill(0, count($ColisIds), '?')); // إنشاء قوالب الاستعلام
        $stmt = $pdo->prepare("SELECT * FROM active_legacy_parcels WHERE colis_id IN ($placeholders)");
        $stmt->execute($ColisIds); // تمرير القيم كمعاملات منفصلة
        $colis = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($colis);
    } catch (PDOException $e) {
        echo json_encode(["error" => "Database error: " . valimexSafeError($e)]);
    }
} else {
    echo json_encode(["error" => "ColisIds parameter is missing"]);
}
?>
