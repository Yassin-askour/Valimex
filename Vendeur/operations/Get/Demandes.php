<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json');

require "../../Config/config.php";
require '../verify.php';

try {
    // Get DataTables parameters
    $start = $_GET['start'] ?? 0;
    $length = $_GET['length'] ?? 10;
    $draw = $_GET['draw'] ?? 1;
    $searchValue = $_GET['search']['value'] ?? '';

    // Base query
    $sql = "SELECT * FROM payment WHERE vendeur_id = :vendeur_id";
    
    // 🔴 تم التصحيح هنا: كانت 'colis' ورجعتها 'payment' باش الحساب يجي هو هادا
    $countSql = "SELECT COUNT(*) FROM payment WHERE vendeur_id = :vendeur_id";

    $params = [':vendeur_id' => $user_id];

    // Apply global search
    if (!empty($searchValue)) {
        $sql .= " AND (reference LIKE :search OR quantity LIKE :search OR prix_total LIKE :search OR frait_total LIKE :search OR revenu_total LIKE :search)";
        $countSql .= " AND (reference LIKE :search OR quantity LIKE :search OR prix_total LIKE :search OR frait_total LIKE :search OR revenu_total LIKE :search)";
        $params[':search'] = "%$searchValue%";
    }

    // Add sorting and pagination
    $sql .= " ORDER BY id DESC LIMIT :start, :length";

    // Get filtered data
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => &$val) {
        $stmt->bindParam($key, $val);
    }
    $stmt->bindParam(':start', $start, PDO::PARAM_INT);
    $stmt->bindParam(':length', $length, PDO::PARAM_INT);
    $stmt->execute();
    $demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get total records count
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => &$val) {
        if ($key !== ':start' && $key !== ':length') {
            $countStmt->bindParam($key, $val);
        }
    }
    $countStmt->execute();
    $totalRecords = $countStmt->fetchColumn();
    $filteredRecords = $totalRecords;

    // Prepare data for DataTables
    $data = [];
    foreach ($demandes as $demande) {
        // حطيت statu ولا statut باش يلا بدلتيها فالطابل تخدم بلا مشاكل
        $statut_val = $demande["statut"] ?? $demande["statu"] ?? 'En cours';
        $badgeClass = $classList[$statut_val] ?? 'primary'; // Fallback لون أزرق يلا مالقاش اللون

        $data[] = [
            htmlspecialchars($demande["reference"]),
            '<span class="badge bg-label-' . htmlspecialchars($badgeClass) . '">' . htmlspecialchars($statut_val) . '</span>',
            htmlspecialchars($demande["quantity"]),
            htmlspecialchars($demande["prix_total"]) . ' DH', // زدت DH هنا للجمالية
        ];
    }

    echo json_encode([
        "draw" => intval($draw),
        "recordsTotal" => $totalRecords,
        "recordsFiltered" => $filteredRecords,
        "data" => $data
    ]);
} catch (Exception $e) {
    echo json_encode([
        "draw" => intval($draw ?? 0),
        "recordsTotal" => 0,
        "recordsFiltered" => 0,
        "data" => [],
        "error" => valimexSafeError($e)
    ]);
}
?>