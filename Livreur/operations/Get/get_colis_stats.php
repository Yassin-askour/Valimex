<?php
require "../../Config/config.php";
require '../verify.php';

header('Content-Type: application/json');

// تحقق من session (ولا user_id لي كاتجيبو من verify.php)
if (!isset($_SESSION['user_id']) && empty($user_id)) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// استعملنا المتغير $user_id لي غالبا كاين ف verify.php
$current_user = isset($user_id) ? $user_id : $_SESSION['user_id'];

// Modification : colis -> expeditions | statu -> statut
$sql = "SELECT 
            COUNT(*) as total_colis,
            SUM(CASE WHEN statut = 'Livré' THEN 1 ELSE 0 END) as total_livre,
            SUM(CASE WHEN statut IN ('Annulé', 'Refusé') THEN 1 ELSE 0 END) as total_annule,
            SUM(CASE WHEN statut = 'Livré' THEN frais_livreur ELSE 0 END) as total_revenu
        FROM active_expeditions
        WHERE livreur_id = :livreur_id";

// --- ملاحظة ---
// يلا بغيتي هاد الأرقام يكونو ديال هاد النهار بوحدو (Aujourd'hui) كيفما كاتب ف Dashboard
// حيد التعليق (//) على السطر لي لتحت :
// $sql .= " AND DATE(creation_date) = CURDATE()";

$stmt = $pdo->prepare($sql);
$stmt->execute([':livreur_id' => $current_user]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

// رجع النتائج كـ JSON
echo json_encode([
    'total_colis'  => (int)($result['total_colis'] ?? 0),
    'total_livre'  => (int)($result['total_livre'] ?? 0),
    'total_annule' => (int)($result['total_annule'] ?? 0),
    // float حيت الفلوس يقدر يكون فيهم الفاصلة
    'total_revenu' => (float)($result['total_revenu'] ?? 0),
]);
?>