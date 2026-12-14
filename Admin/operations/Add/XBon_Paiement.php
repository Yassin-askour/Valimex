<?php
include "../../Config/config.php";
include "../verify.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération w sécurisation dyal les inputs
    $hub_id = isset($_POST['hub_id']) ? intval($_POST['hub_id']) : 0;
    $livreur_id = isset($_POST['livreur_id']) ? intval($_POST['livreur_id']) : 0;

    if ($hub_id > 0 && $livreur_id > 0) {
        try {
            $pdo->beginTransaction();
            // 1. Njbdo les informations dyal Livreur w la zone dyalo
            $stmt_livreur = $pdo->prepare("SELECT nom_complet, zone_id FROM livreurs WHERE id = :id");
            $stmt_livreur->execute([':id' => $livreur_id]);
            $livreur_data = $stmt_livreur->fetch(PDO::FETCH_ASSOC);

            if (!$livreur_data) {
                throw new Exception("Livreur introuvable.");
            }

            $livreur_nom = $livreur_data['nom_complet'];
            $zone_id = $livreur_data['zone_id'] ?? 0; // 0 wla id dyal zone par defaut

            // 2. Njbdo smit l'Hub
            $stmt_hub = $pdo->prepare("SELECT nom, zone FROM hubs WHERE id = :id");
            $stmt_hub->execute([':id' => $hub_id]);
            $hub_data = $stmt_hub->fetch(PDO::FETCH_ASSOC);

            if (!$hub_data) {
                throw new Exception("Hub introuvable.");
            }

            // 3. Njbdo smit la Zone
            $zone_nom = $hub_data["zone"];
            $hub_nom = $hub_data["nom"];

            $stmt_colis = $pdo->prepare("SELECT id, prix, frais_livreur FROM expeditions WHERE livreur_id = :livreur_id AND status_code = 'delivered' AND statut_paiement = 'Non Payé' AND (bon_paiement_id IS NULL OR bon_paiement_id = 0)");
            $stmt_colis->execute([':livreur_id' => $livreur_id]);
            $colis_list = $stmt_colis->fetchAll(PDO::FETCH_ASSOC);

            // Ila mal9a 7ta colis, maghaycreaych lbon w ghay7bes
            $nbr_colis_livre = count($colis_list);
            if ($nbr_colis_livre == 0) {
                throw new Exception("Aucun colis livré et non payé trouvé pour ce livreur.");
            }

            // 5. N7esbo lflous w njem3o les IDs dyal les colis
            $colis_ids_array = [];
            $montant_total = 0;
            $frais_livraison_total = 0;

            foreach ($colis_list as $colis) {
                $colis_ids_array[] = $colis['id'];
                $montant_total += $colis['prix'];
                $frais_livraison_total += $colis['frais_livreur'];
            }

            $colis_ids_string = implode(',', $colis_ids_array); // Matlan: "10,25,30"
            $net_a_payer = $montant_total - $frais_livraison_total; // Lflous li ghay3tik livreur - lkhalas dyalo
            $reste_a_payer = $net_a_payer; // F lbdiya, ba9i makhles walo, ya3ni reste = net

            // 6. Ncreyiw référence unique lhad lbon
            $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $unique_suffix = '';
            for ($i = 0; $i < 10; $i++) {
                $unique_suffix .= $characters[rand(0, strlen($characters) - 1)];
            }
            $reference_bon = 'BP-' . $unique_suffix; 

            // 7. N'insériw les données f la table "bons_paiement_livreur"
            $sql_insert = "INSERT INTO bons_paiement_livreur (reference, hub_id, hub_name, zone_id, zone_name, livreur_id, livreur_name, colis_ids, nbr_colis_livre, montant_total, frais_livraison, net_a_payer, reste_a_payer, statut) 
                    VALUES (:reference, :hub_id, :hub_name, :zone_id, :zone_name, :livreur_id, :livreur_name, :colis_ids, :nbr_colis_livre, :montant_total, :frais_livraison, :net_a_payer, :reste_a_payer, 'Brouillon')";
            
            $stmt_insert = $pdo->prepare($sql_insert);
            $stmt_insert->execute([
                ':reference'       => $reference_bon,
                ':hub_id'          => $hub_id,
                ':hub_name'        => $hub_nom,
                ':zone_id'         => $zone_id,
                ':zone_name'       => $zone_nom,
                ':livreur_id'      => $livreur_id,
                ':livreur_name'    => $livreur_nom,
                ':colis_ids'       => $colis_ids_string,
                ':nbr_colis_livre' => $nbr_colis_livre,
                ':montant_total'   => $montant_total,
                ':frais_livraison' => $frais_livraison_total,
                ':net_a_payer'     => $net_a_payer,
                ':reste_a_payer'   => $reste_a_payer
            ]);

            // Njibo l'ID dyal had lbon li yalah tcreea
            $bon_paiement_id = $pdo->lastInsertId();

            // 8. 🔥 Update dyal les Colis f table 'expeditions'
            // N7etto fihom l'ID w la Reference dyal lbon bach ytsabou tmerkaw
            
            // Tansaybo des points d'interrogation (?) 3la 7ssab ch7al mn colis 3ndna bach tkon secure
            $placeholders = str_repeat('?,', count($colis_ids_array) - 1) . '?'; 
            
            $sql_update_colis = "UPDATE expeditions SET bon_paiement_id = ?, bon_paiement_ref = ? WHERE id IN ($placeholders)";
            
            $stmt_update = $pdo->prepare($sql_update_colis);
            
            // Les valeurs li ghaytb3to f la requête dyal l'update (L'ID lbon, Ref lbon, 3ad les IDs dyal les colis)
            $update_params = array_merge([$bon_paiement_id, $reference_bon], $colis_ids_array);
            $stmt_update->execute($update_params);

            // ✅ Validation finale de la transaction (Kolchi daz mzyan, on enregistre !)
            $pdo->commit();

            header("Location: ../../Liste_Bon_Paiement_Pour_Livreur");
            exit();

        } catch (Exception $e) {
            // ❌ Ila w9a3 chi ghalat (f insert wla update wla mal9ach colis), on annule tout
            $pdo->rollBack();
            // $e->getMessage() katjib lik l'erreur b dbt (b7al "Aucun colis trouvé...")
            message(valimexSafeError($e), "../../Ajouter_Bon_Paiement", "error");
            exit();
        }
    } else {
        message("Veuillez choisir un Hub et un Livreur valides.", "../../Ajouter_Bon_Paiement", "error");
    }
} else {
    header("Location: ../../Ajouter_Bon_Paiement");
    exit();
}
?>
