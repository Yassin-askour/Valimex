<?php
include "../../Config/config.php";
include "../verify.php";
require_once __DIR__ . '/../../../Config/Locations.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    valimexRequireFormToken('admin-ville-catalog');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['zones_id'])) {
    
    // 1. Récupération w nettoyage dyal les données
    $ville_id = intval($_POST['id']);
    $zoneSelection = valimexPostText('zones_id');
    $new_zones_id = $zoneSelection === '' ? null : valimexLocationId($zoneSelection);
    $name = valimexPostText('name');
    $reference = valimexPostText('reference');
    $integer = static fn ($field) => filter_var(valimexPostText($field), FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
    if (!is_string($_POST['frais_livraison_m'] ?? null) || !is_string($_POST['frais_livraison_a'] ?? null)) {
        message('Rechargez la liste des villes avant de modifier les deux tarifs.', $Prev_Page, 'error');
    }
    $frais_livraison_m = valimexPostText('frais_livraison_m') === '' ? null : $integer('frais_livraison_m');
    $frais_livraison_a = valimexPostText('frais_livraison_a') === '' ? null : $integer('frais_livraison_a');
    $frais_retour_m = $integer('frais_retour_m');
    $frais_retour_a = $integer('frais_retour_a');
    
    $delai_min = $integer('delai_min');
    $delai_max = $integer('delai_max');
    
    $code_envoie = valimexPostText('code_envoie');
    $code_retour = valimexPostText('code_retour');
    $statu = valimexPostText('statu');
    if (in_array(false, [$frais_livraison_m, $frais_livraison_a, $frais_retour_m, $frais_retour_a, $delai_min, $delai_max], true)
        || $delai_min > $delai_max) {
        message('Indiquez des frais positifs ou nuls et un délai maximum supérieur ou égal au minimum.', $Prev_Page, 'error');
    }

    if ($ville_id > 0 && $new_zones_id !== 0 && !empty($name)) {
        try {
            // Kanbdaw Transaction
            $pdo->beginTransaction();

            // 2. Njibo l'ID dyal la zone l9dima 9bel mandiro l'Update
            $stmtOldZone = $pdo->prepare("SELECT * FROM villes WHERE id = :id FOR UPDATE");
            $stmtOldZone->execute([':id' => $ville_id]);
            $city = $stmtOldZone->fetch(PDO::FETCH_ASSOC);
            if (!$city) {
                throw new DomainException('Ville introuvable.');
            }
            $states = [];
            foreach (['same' => $frais_livraison_m, 'other' => $frais_livraison_a] as $case => $fee) {
                $states[$case] = $fee !== null ? 'configured'
                    : (valimexCityDeliveryState($city, $case) === 'review' ? 'review' : 'missing');
            }
            $taken = $pdo->prepare('SELECT 1 FROM villes WHERE reference = ? AND id <> ?');
            $taken->execute([$reference, $ville_id]);
            if (!valimexValidCityReference($name, $reference) || $taken->fetchColumn()) {
                throw new DomainException('Indiquez une référence unique de trois lettres majuscules tirées du nom de la ville.');
            }
            $old_zones_id = $city['zones_id'] === null ? null : (int) $city['zones_id'];

            // 3. Njibo smit la zone jdida (7it khassna nsjloha f champs zones_name)
            $stmtNewZoneName = $pdo->prepare("SELECT name FROM zones WHERE id = ? AND (statu = 'Active' OR id = ?) FOR UPDATE");
            $new_zones_name = '';
            if ($new_zones_id !== null) {
                $stmtNewZoneName->execute([$new_zones_id, $old_zones_id]);
                $new_zones_name = $stmtNewZoneName->fetchColumn();
                if (!$new_zones_name) throw new DomainException('La zone sélectionnée est introuvable.');
            }

            $matches = valimexCityIndex(valimexCityCatalog($pdo, false))[valimexCityKey($name)] ?? [];
            foreach ($matches as $match) {
                if ((int) $match['id'] !== $ville_id && ($match['zones_id'] === null || (int) $match['zones_id'] === $new_zones_id)) {
                    throw new DomainException('Ce nom ou alias de ville existe déjà dans le catalogue.');
                }
            }
            if ($old_zones_id !== null && $old_zones_id !== $new_zones_id) {
                $used = $pdo->prepare('SELECT 1 FROM hubs WHERE ville_id = ?
                    UNION ALL SELECT 1 FROM expeditions WHERE ville_livraison_id = ? OR ville_ramassage_id = ?
                    UNION ALL SELECT 1 FROM colis WHERE ville_ramassage_id = ? OR client_ville = ?
                    UNION ALL SELECT 1 FROM ramassage WHERE vendeur_ville = ? LIMIT 1');
                $used->execute([$ville_id, $ville_id, $ville_id, $ville_id, $city['name'], $city['name']]);
                if ($used->fetchColumn()) {
                    throw new DomainException('Cette ville est déjà utilisée dans le réseau ou dans des colis. Son changement de zone nécessite une vérification des affectations.');
                }
            }
            if ($name !== $city['name']) {
                $used = $pdo->prepare('SELECT id FROM vendeurs WHERE ville_ramassage = ? LIMIT 1');
                $used->execute([$city['name']]);
                if ($used->fetchColumn()) {
                    throw new DomainException('Des comptes vendeur utilisent encore ce nom de ville pour leur adresse de ramassage.');
                }
            }
            if (!in_array($statu, ['Active', 'Inactive', 'Archive'], true)) {
                throw new DomainException('Statut de ville invalide.');
            }
            if ($statu !== 'Active') {
                valimexRequireNoActiveHubs($pdo, 'ville_id', $ville_id);
            }

            // 4. L'Update dyal la Ville
            $sqlUpdateVille = "UPDATE villes SET 
                        name = :name,
                        zones_id = :zones_id,
                        zones_name = :zones_name,
                        reference = :reference,
                        tariff_same_state = :same_state,
                        tariff_other_state = :other_state,
                        frais_livraison_m = :f_liv_m,
                        frais_livraison_a = :f_liv_a,
                        frais_retour_m = :f_ret_m,
                        frais_retour_a = :f_ret_a,
                        delai_min = :d_min,
                        delai_max = :d_max,
                        code_envoie = :c_envoie,
                        code_retour = :c_retour,
                        statu = :statu
                    WHERE id = :id";

            $stmtUpdateVille = $pdo->prepare($sqlUpdateVille);
            $stmtUpdateVille->execute([
                ':name' => $name,
                ':zones_id' => $new_zones_id,
                ':zones_name' => $new_zones_name,
                ':reference' => $reference,
                ':same_state' => $states['same'],
                ':other_state' => $states['other'],
                ':f_liv_m' => $frais_livraison_m ?? $city['frais_livraison_m'],
                ':f_liv_a' => $frais_livraison_a ?? $city['frais_livraison_a'],
                ':f_ret_m' => $frais_retour_m,
                ':f_ret_a' => $frais_retour_a,
                ':d_min' => $delai_min,
                ':d_max' => $delai_max,
                ':c_envoie' => !empty($code_envoie) ? $code_envoie : NULL,
                ':c_retour' => $code_retour,
                ':statu' => $statu,
                ':id' => $ville_id
            ]);

            // 5. L'Astuce dyal l7sab (Mise à jour dyal les Zones)
            // Hadi requête kansta3mloha bach n7esbo l3adad w njm3o l'IDs
            $sqlUpdateZoneStats = "UPDATE zones SET villes = (SELECT COUNT(*) FROM villes WHERE zones_id = :zid1), villes_ids = (SELECT COALESCE(GROUP_CONCAT(id ORDER BY id SEPARATOR ','), '') FROM villes WHERE zones_id = :zid2) WHERE id = :zid3";
            
            $stmtUpdateZoneStats = $pdo->prepare($sqlUpdateZoneStats);

            // A) Kanbdaw b la zone jdida (kandiro liha Update dima)
            if ($new_zones_id !== null) $stmtUpdateZoneStats->execute([
                ':zid1' => $new_zones_id, 
                ':zid2' => $new_zones_id,
                ':zid3' => $new_zones_id
            ]);

            // B) Ila tbdelat la zone (ya3ni l9dima mkhalfa 3la jdida), khassna ndiro Update 7ta l zone l9dima bach yn9es mnha l'ID w l3adad
            if ($old_zones_id && $old_zones_id != $new_zones_id) {
                $stmtUpdateZoneStats->execute([
                    ':zid1' => $old_zones_id, 
                    ':zid2' => $old_zones_id,
                    ':zid3' => $old_zones_id
                ]);
            }

            // 6. Kolchi daze mzyan, kanvalidiw!
            $pdo->commit();

            message("La ville a été modifiée avec succès.", $Prev_Page, "success");

        } catch (Exception $e) {
            // Ila w93at chi erreur, kanrj3o kolchi kima kan
            if ($pdo->inTransaction()) $pdo->rollBack();
            message("Erreur : " . valimexSafeError($e), $Prev_Page, "error");
        }
    } else {
        message("Veuillez remplir tous les champs obligatoires.", $Prev_Page, "error");
    }
} else {
    message("Requête invalide.", $Prev_Page, "error");
}
?>
