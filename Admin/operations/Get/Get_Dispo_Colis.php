<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Admin_Parcel_Status.php';

header('Content-Type: application/json; charset=utf-8');

$response = ["data" => []];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $hub_id = isset($_POST['hub_id']) ? intval($_POST['hub_id']) : 0;
    $bon_id = isset($_POST['bon_id']) ? intval($_POST['bon_id']) : 0;

    if ($hub_id > 0) {
        try {
            $sql = 'SELECT e.tracking_code, e.client_name, e.client_phone, e.client_ville, e.prix, e.statut, e.status_code
                FROM active_expeditions e JOIN hubs h ON h.id = e.hub_id
                WHERE e.hub_id = :hub_id AND COALESCE(e.livreur_id, 0) = 0 AND e.bon_distribution_id IS NULL AND '
                . adminDispatchReadySql() . ' ORDER BY e.creation_date DESC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':hub_id' => $hub_id
            ]);
            $colis_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($colis_disponibles) {
                foreach ($colis_disponibles as &$colis) {
                    // N9ad NULL, empty string, wla whitespace
                    $colis['main_status'] = parcelStatusView($colis['status_code'] ?? $colis['statut'], $colis['statut']);
                    $name  = trim($colis['client_name']  ?? '');
                    $phone = trim($colis['client_phone'] ?? '');
                    $ville = trim($colis['client_ville'] ?? '');

                    $colis['client_name']  = ($name  !== '') ? $name  : 'N/A';
                    $colis['client_phone'] = ($phone !== '') ? $phone : 'N/A';
                    $colis['client_ville'] = ($ville !== '') ? $ville : 'N/A';
                    $colis['prix'] = is_numeric($colis['prix'] ?? null)
                        ? number_format((float)$colis['prix'], 2, '.', '')
                        : '0.00';
                }
                unset($colis); // Hssn l-reference
                $response["data"] = $colis_disponibles;
            }
        } catch (PDOException $e) {
            error_log("Erreur Get_Dispo_Colis.php : " . valimexSafeError($e));
        }
    }
}

echo json_encode($response);
exit();
