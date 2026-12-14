<?php
require "../../Config/config.php";
require '../verify.php';

header('Content-Type: application/json');

try {
    if (!isset($user_id) || !$user_id) {
        echo json_encode(["error" => "Utilisateur non connecté"]);
        exit;
    }

    $days = isset($_GET['days']) ? (int)$_GET['days'] : 30; // By default 30 jours

    $startDate = date("Y-m-d 00:00:00", strtotime("-$days days"));
    $endDate   = date("Y-m-d 23:59:59");
    
    // N7awlo startDate l'format d'yal nhar bach nkhdmo biha f SQL bla machakil
    $safeStartDate = date("Y-m-d", strtotime($startDate));
    $safeEndDate   = date("Y-m-d", strtotime($endDate));

    // اختيار التجميع المناسب
    // Modifictaion: khdemna b 'dates.d' li katji mn l'CTE bach les dates li mafihomch lkhedma hta homa ytgroupaw
    if ($days == 7 || $days == 15) {
        // ----------- يوم بيوم -----------
        $groupBy = "dates.d";
        $selectDate = "dates.d";
    } elseif ($days == 30) {
        // ----------- كل يومين -----------
        $groupBy = "FLOOR((TO_DAYS(dates.d) - TO_DAYS('{$safeStartDate}')) / 2)";
        $selectDate = "MIN(dates.d)"; // ناخد أول نهار ك label
    } elseif ($days == 180 || $days == 365) {
        // ----------- شهريا -----------
        $groupBy = "YEAR(dates.d), MONTH(dates.d)";
        $selectDate = "DATE_FORMAT(dates.d, '%Y-%m')";
    } else {
        // fallback → يوم بيوم
        $groupBy = "dates.d";
        $selectDate = "dates.d";
    }

    // Modification : dkhlna {$selectDate} w {$groupBy} l'requête
    $sql = "WITH RECURSIVE dates AS (
                SELECT DATE(:startDate) as d 
                UNION ALL 
                SELECT DATE_ADD(d, INTERVAL 1 DAY) FROM dates WHERE d < DATE(:endDate)
            )
            SELECT 
                {$selectDate} as periode, 
                COALESCE(SUM(b.num_colis_bon_payment), 0) as livre, 
                COALESCE(SUM(b.num_colis_bon_retour), 0) as retour, 
                COALESCE(SUM(b.num_colis_bon_verification), 0) as verification
            FROM dates 
            LEFT JOIN bon b ON DATE(b.date_creation) = dates.d AND b.livreur_id = :user_id 
            GROUP BY {$groupBy} 
            ORDER BY MIN(dates.d) ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ":user_id"   => $user_id,
        ":startDate" => $safeStartDate,
        ":endDate"   => $safeEndDate
    ]);

    $dates = [];
    $livre_data = [];
    $annule_data = [];
    
    // Modification : declarina verification_data f blast refuses_data
    $verification_data = []; 

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $dates[] = $row['periode'];
        $livre_data[] = (int)$row['livre'];
        $annule_data[] = (int)$row['retour'];
        $verification_data[] = (int)$row['verification'];
    }

    echo json_encode([
        "error" => false,
        "dates" => $dates,
        "Livre_data" => $livre_data,
        "Annule_data" => $annule_data,
        "verification_data" => $verification_data
    ]);
} catch (Exception $e) {
    echo json_encode(["error" => valimexSafeError($e)]);
}
?>