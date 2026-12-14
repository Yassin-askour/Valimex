<?php
require "../../Config/config.php";
require '../verify.php';

header('Content-Type: application/json');

try {
    if (!$user_id) {
        echo json_encode(["error" => "Utilisateur non connecté"]);
        exit;
    }

    // تاريخ بداية الشهر الحالي
    $startMonth = date("Y-m-01 00:00:00");
    $endMonth   = date("Y-m-d 23:59:59");

    // Total colis livrés
    $sql_livre = "SELECT COALESCE(SUM(num_colis_bon_payment),0) AS total_livres FROM bon WHERE livreur_id = :user_id AND date_enregistrement BETWEEN :startMonth AND :endMonth";
    $stmt = $pdo->prepare($sql_livre);
    $stmt->execute([
        ":user_id" => $user_id,
        ":startMonth" => $startMonth,
        ":endMonth" => $endMonth
    ]);
    $rowLivre = $stmt->fetch(PDO::FETCH_ASSOC);

    // Total colis retours
    $sql_retour = "SELECT COALESCE(SUM(num_colis_bon_retour),0) AS total_retours FROM bon WHERE livreur_id = :user_id AND date_enregistrement BETWEEN :startMonth AND :endMonth";
    $stmt2 = $pdo->prepare($sql_retour);
    $stmt2->execute([
        ":user_id" => $user_id,
        ":startMonth" => $startMonth,
        ":endMonth" => $endMonth
    ]);
    $rowRetour = $stmt2->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "error" => false,
        "colis_livres" => (int)$rowLivre['total_livres'],
        "colis_retours" => (int)$rowRetour['total_retours']
    ]);
} catch (Exception $e) {
    echo json_encode(["error" => valimexSafeError($e)]);
}
