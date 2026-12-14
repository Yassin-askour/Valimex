<?php
include "../../Config/config.php";
include "../verify.php";
require_once __DIR__ . '/../../../Config/Locations.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    valimexRequireFormToken('admin-zone-catalog');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    
    // 1. Récupération w nettoyage dyal les données
    $id = intval($_POST['id']);
    $reference = trim($_POST['reference']);
    $name = trim($_POST['name']);
    
    $frais_livraison_m = intval($_POST['frais_livraison_m']);
    $frais_livraison_a = intval($_POST['frais_livraison_a']);
    $frais_retour_m = intval($_POST['frais_retour_m']);
    $frais_retour_a = intval($_POST['frais_retour_a']);
    
    $delai_min = intval($_POST['delai_min']);
    $delai_max = intval($_POST['delai_max']);
    
    $code_envoie = trim($_POST['code_envoie']);
    $code_retour = trim($_POST['code_retour']);
    $statu = $_POST['statu'];

    // 2. Kant2kdo bali l'ID s7i7 w les champs s7a7 (name w reference khashom ykono 3amrin)
    if ($id > 0 && !empty($reference) && !empty($name)) {
        try {
            $pdo->beginTransaction();
            $current = $pdo->prepare('SELECT id FROM zones WHERE id = ? FOR UPDATE');
            $current->execute([$id]);
            if (!$current->fetchColumn() || !in_array($statu, ['Active', 'Inactive'], true)) {
                throw new DomainException('Zone ou statut invalide.');
            }
            $duplicate = $pdo->prepare('SELECT id FROM zones WHERE name = ? AND id <> ? LIMIT 1');
            $duplicate->execute([$name, $id]);
            if ($duplicate->fetchColumn()) {
                throw new DomainException('Une zone porte déjà ce nom.');
            }
            if ($statu !== 'Active') {
                valimexRequireNoActiveHubs($pdo, 'zone_id', $id);
            }
            // 3. La requête dyal l'Update
            $sql = "UPDATE zones SET reference = :reference,name = :name,frais_livraison_m = :f_liv_m,frais_livraison_a = :f_liv_a,frais_retour_m = :f_ret_m,frais_retour_a = :f_ret_a,delai_min = :d_min,delai_max = :d_max,code_envoie = :c_envoie,code_retour = :c_retour,statu = :statu WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            
            // 4. Kanrbtou les variables m3a la requête (Binding)
            $stmt->bindParam(':reference', $reference);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':f_liv_m', $frais_livraison_m, PDO::PARAM_INT);
            $stmt->bindParam(':f_liv_a', $frais_livraison_a, PDO::PARAM_INT);
            $stmt->bindParam(':f_ret_m', $frais_retour_m, PDO::PARAM_INT);
            $stmt->bindParam(':f_ret_a', $frais_retour_a, PDO::PARAM_INT);
            $stmt->bindParam(':d_min', $delai_min, PDO::PARAM_INT);
            $stmt->bindParam(':d_max', $delai_max, PDO::PARAM_INT);
            $stmt->bindParam(':c_envoie', $code_envoie);
            $stmt->bindParam(':c_retour', $code_retour);
            $stmt->bindParam(':statu', $statu);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            $stmt->execute();
            $pdo->prepare('UPDATE villes SET zones_name = ? WHERE zones_id = ?')->execute([$name, $id]);
            $pdo->commit();
            message('La zone a été modifiée avec succès.', $Prev_Page, 'success');
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            message(valimexSafeError($error), $Prev_Page, 'error');
        }
    } else {
        message("Veuillez remplir tous les champs obligatoires correctement.", $Prev_Page, "error");
    }
} else {
    message("Requête invalide.", $Prev_Page, "error");
}
?>