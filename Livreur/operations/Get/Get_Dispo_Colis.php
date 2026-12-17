<?php
require "../../Config/config.php";
require '../verify.php';

header('Content-Type: application/json; charset=utf-8');

$response = ["data" => []];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $hub_id = isset($_POST['hub_id']) ? intval($_POST['hub_id']) : 0;
    $bon_id = isset($_POST['bon_id']) ? intval($_POST['bon_id']) : 0;

    if ($hub_id > 0) {
        try {
            $sql = "SELECT 
                        tracking_code, 
                        client_name, 
                        client_phone, 
                        client_ville, 
                        prix, 
                        statut, status_code 
                    FROM active_expeditions expeditions
                    WHERE hub_id = :hub_id AND hub_id = (SELECT hub_id FROM livreurs WHERE id = :courier) AND statut = 'Reçu Ville' 
                    AND NOT EXISTS (SELECT 1 FROM bon_reception_colis m WHERE m.open_colis_id = expeditions.id)
                    AND bon_distribution_id IS NULL
                    ORDER BY creation_date DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':hub_id' => $hub_id, ':courier' => $user_id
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
