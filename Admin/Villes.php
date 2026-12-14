<?php
include "../../Config/config.php";
include "../verify.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zone_id']) && isset($_POST['villes_names'])) {

    $zone_id = intval($_POST['zone_id']);
    $villes_textarea = $_POST['villes_names'];
    
    // Njibo les autres données
    $reference = trim($_POST['reference']);
    $code_envoie = trim($_POST['code_envoie']);
    $code_retour = trim($_POST['code_retour']);
    
    $frais_livraison_m = intval($_POST['frais_livraison_m']);
    $frais_livraison_a = intval($_POST['frais_livraison_a']);
    $frais_retour_m = intval($_POST['frais_retour_m']);
    $frais_retour_a = intval($_POST['frais_retour_a']);
    
    $delai_min = intval($_POST['delai_min']);
    $delai_max = intval($_POST['delai_max']);

    if ($zone_id > 0 && !empty($villes_textarea)) {
        try {
            $pdo->beginTransaction();

            // 1. Njibo smit la zone
            $stmtZone = $pdo->prepare("SELECT name FROM zones WHERE id = :id");
            $stmtZone->execute([':id' => $zone_id]);
            $zone = $stmtZone->fetch(PDO::FETCH_ASSOC);
            
            if (!$zone) {
                throw new Exception("Zone introuvable.");
            }
            $zones_name = $zone['name'];

            // 2. Nwejdou la requête dyal l'Insertion l table villes
            $sqlInsert = "INSERT INTO villes 
                (name, zones_name, zones_id, reference, statu, frais_livraison_m, frais_livraison_a, frais_retour_m, frais_retour_a, delai_min, delai_max, code_envoie, code_retour) 
                VALUES 
                (:name, :zones_name, :zones_id, :reference, 'Active', :frais_livraison_m, :frais_livraison_a, :frais_retour_m, :frais_retour_a, :delai_min, :delai_max, :code_envoie, :code_retour)";
            
            $stmtInsert = $pdo->prepare($sqlInsert);

            $liste_villes = explode("\n", $villes_textarea);
            $villes_ajoutees = 0;

            foreach ($liste_villes as $ville_name) {
                $ville_name = trim($ville_name);
                
                if (!empty($ville_name)) {
                    $stmtInsert->execute([
                        ':name' => $ville_name,
                        ':zones_name' => $zones_name,
                        ':zones_id' => $zone_id,
                        ':reference' => $reference,
                        ':frais_livraison_m' => $frais_livraison_m,
                        ':frais_livraison_a' => $frais_livraison_a,
                        ':frais_retour_m' => $frais_retour_m,
                        ':frais_retour_a' => $frais_retour_a,
                        ':delai_min' => $delai_min,
                        ':delai_max' => $delai_max,
                        ':code_envoie' => !empty($code_envoie) ? $code_envoie : NULL,
                        ':code_retour' => $code_retour
                    ]);
                    $villes_ajoutees++;
                }
            }

            // 4. L'UPDATE jdid : Kay7seb l3adad (COUNT) w kayjme3 les IDs (GROUP_CONCAT) f d9a we7da
            $sqlUpdateZone = "UPDATE zones SET villes = (SELECT COUNT(*) FROM villes WHERE zones_id = :zid1),
                                villes_ids = (SELECT GROUP_CONCAT(id SEPARATOR ',') FROM villes WHERE zones_id = :zid2) WHERE id = :zid3";
            
            $stmtUpdateZone = $pdo->prepare($sqlUpdateZone);
            $stmtUpdateZone->execute([
                ':zid1' => $zone_id, 
                ':zid2' => $zone_id,
                ':zid3' => $zone_id
            ]);

            $pdo->commit();

            if ($villes_ajoutees > 0) {
                message("$villes_ajoutees ville(s) ajoutée(s) avec succès.", $Prev_Page, "success");
            } else {
                message("Aucune ville valide n'a été trouvée dans le texte.", $Prev_Page, "warning");
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            message("Erreur : " . valimexSafeError($e), $Prev_Page, "error");
        }
    } else {
        message("Veuillez sélectionner une zone et entrer au moins une ville.", $Prev_Page, "error");
    }
} else {
    message("Requête invalide.", $Prev_Page, "error");
}
?>