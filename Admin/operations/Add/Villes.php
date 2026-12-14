<?php
include "../../Config/config.php";
include "../verify.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    valimexRequireFormToken('admin-ville-catalog');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zone_id']) && isset($_POST['villes_names'])) {

    $zone_id = valimexLocationId($_POST['zone_id']);
    $villes_textarea = valimexPostText('villes_names');
    
    // Njibo les autres données
    $reference = valimexPostText('reference');
    $code_envoie = valimexPostText('code_envoie');
    $code_retour = valimexPostText('code_retour');
    
    $integer = static fn ($field) => filter_var(valimexPostText($field), FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
    $frais_livraison_m = $integer('frais_livraison_m');
    $frais_livraison_a = $integer('frais_livraison_a');
    $frais_retour_m = $integer('frais_retour_m');
    $frais_retour_a = $integer('frais_retour_a');
    
    $delai_min = $integer('delai_min');
    $delai_max = $integer('delai_max');
    if (in_array(false, [$frais_livraison_m, $frais_livraison_a, $frais_retour_m, $frais_retour_a, $delai_min, $delai_max], true)
        || $delai_min > $delai_max) {
        message('Indiquez des frais positifs ou nuls et un délai maximum supérieur ou égal au minimum.', $Prev_Page, 'error');
    }

    if ($zone_id > 0 && !empty($villes_textarea)) {
        try {
            $pdo->beginTransaction();

            // 1. Njibo smit la zone
            $stmtZone = $pdo->prepare("SELECT name FROM zones WHERE id = :id AND statu = 'Active' FOR UPDATE");
            $stmtZone->execute([':id' => $zone_id]);
            $zone = $stmtZone->fetch(PDO::FETCH_ASSOC);
            
            if (!$zone) {
                throw new DomainException("Sélectionnez une zone active.");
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
            $cityMatches = valimexCityIndex(valimexCityCatalog($pdo, false));
            $references = array_fill_keys($pdo->query('SELECT reference FROM villes')->fetchAll(PDO::FETCH_COLUMN), true);
            $addedNames = [];
            if ($reference !== '' && count(array_filter(array_map('trim', $liste_villes))) !== 1) {
                throw new DomainException('Laissez la référence vide pour générer un code pour chaque ville.');
            }

            foreach ($liste_villes as $ville_name) {
                $ville_name = trim($ville_name);
                
                if ($ville_name !== '') {
                    $key = valimexCityKey($ville_name);
                    $matches = array_filter($cityMatches[$key] ?? [], static fn ($city) => !$city['delivery_zone_ids'] || in_array($zone_id, $city['delivery_zone_ids'], true));
                    if (!$key || $matches || isset($addedNames[$key])) {
                        throw new DomainException('Un nom ou un alias existe déjà dans cette zone ou parmi les villes non affectées.');
                    }
                    $addedNames[$key] = true;
                    $code = $reference;
                    if ($code === '') {
                        $code = current(array_diff(valimexCityReferenceCandidates($ville_name), array_keys($references))) ?: '';
                    }
                    if (!valimexValidCityReference($ville_name, $code) || isset($references[$code])) {
                        throw new DomainException('Indiquez une référence unique de trois lettres majuscules tirées du nom de la ville.');
                    }
                    $references[$code] = true;
                    $stmtInsert->execute([
                        ':name' => $ville_name,
                        ':zones_name' => $zones_name,
                        ':zones_id' => $zone_id,
                        ':reference' => $code,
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
                                villes_ids = (SELECT COALESCE(GROUP_CONCAT(id ORDER BY id SEPARATOR ','), '') FROM villes WHERE zones_id = :zid2) WHERE id = :zid3";
            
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
