<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json');

require "../../Config/config.php";
require '../verify.php';
$user_id = $_SESSION['user_id'] ?? 0;

// 1. لاكيط SQL مقادة على الطابل الجديدة
$sql = "SELECT 
            DATE(creation_date) AS date, 
            COUNT(*) AS total_colis, 
            SUM(CASE WHEN status_code = 'delivered' THEN 1 ELSE 0 END) AS livre_colis 
        FROM active_expeditions
        WHERE vendeur_id = :vendeur_id 
        AND creation_date >= CURDATE() - INTERVAL 6 DAY 
        GROUP BY DATE(creation_date) 
        ORDER BY DATE(creation_date)";
        
$stmt = $pdo->prepare($sql);
$stmt->execute([':vendeur_id' => $user_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$days = $totalColis = $livreColis = [];

// مصفوفة باش نترجمو الشهور للفرونسي فـ المبيان
$moisFr = [
    'Jan' => 'Janv', 'Feb' => 'Fév', 'Mar' => 'Mars', 'Apr' => 'Avr',
    'May' => 'Mai', 'Jun' => 'Juin', 'Jul' => 'Juil', 'Aug' => 'Août',
    'Sep' => 'Sept', 'Oct' => 'Oct', 'Nov' => 'Nov', 'Dec' => 'Déc'
];

// 2. كنجبدو 7 أيام اللخرة وكنعمروهم بـ 0 كـ قيمة افتراضية
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    
    // فورمات ديال التاريخ (مثلا: 17 Mai)
    $label_en = date('j M', strtotime($d));
    $label_fr = strtr($label_en, $moisFr);
    
    $days[] = $label_fr;
    $totalColis[] = 0;
    $livreColis[] = 0;
}

// 3. كنعمرو الداتا اللي جبنا من لاباز دوني فـ بلاصتها
foreach ($results as $row) {
    $label_en = date('j M', strtotime($row['date']));
    $label_fr = strtr($label_en, $moisFr);
    
    $index = array_search($label_fr, $days);
    if ($index !== false) {
        $totalColis[$index] = (int)$row['total_colis'];
        $livreColis[$index] = (int)$row['livre_colis'];
    }
}

// 4. كنصيفطو الداتا بـ JSON
echo json_encode([
    'days'       => $days,
    'totalColis' => $totalColis,
    'livreColis' => $livreColis
]);
?>