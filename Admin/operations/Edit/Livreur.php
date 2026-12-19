<?php
include "../../Config/config.php";
include "../verify.php";
require_once __DIR__ . '/../../../Config/Upload_Security.php';
require_once __DIR__ . '/../../../Config/Public_Auth.php';
require_once __DIR__ . '/../../../Config/Locations.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $nom_complet = isset($_POST['nom_complet']) ? trim($_POST['nom_complet']) : null;
    $telephone = valimexMoroccanPhone(valimexPostText('telephone'));
    $email = valimexPostText('email');
    $mot_de_passe = valimexPostText('mot_de_passe');
    $zone_id = valimexLocationId($_POST['zone_id'] ?? null);
    $hub_id = valimexLocationId($_POST['hub_id'] ?? null);
    $adresse = isset($_POST['adresse']) ? trim($_POST['adresse']) : null;
    $cin = strtoupper(valimexPostText('cin'));
    $ice = isset($_POST['ice']) ? trim($_POST['ice']) : null;
    $nom_banque = isset($_POST['nom_banque']) ? trim($_POST['nom_banque']) : null;
    $rib = isset($_POST['rib']) ? trim($_POST['rib']) : null;

    if ($id > 0 && $nom_complet && $telephone && $email && $zone_id && $hub_id) {
        
        try {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                message('Saisissez une adresse e-mail valide.', $Prev_Page, 'error');
            }
            if ($mot_de_passe !== '' && !valimexNewPasswordValid($mot_de_passe)) {
                message('Le mot de passe doit avoir une longueur de 8 à 72 octets.', $Prev_Page, 'error');
            }
            valimexLockCourierIdentity($pdo);
            if (!valimexCourierIdentityAvailable($pdo, $email, $telephone, $cin, $id)) {
                message('L’e-mail, le téléphone ou le CIN est déjà utilisé.', $Prev_Page, 'error');
            }
            $pdo->beginTransaction();
            valimexRequireActiveHub($pdo, $hub_id, $zone_id);
            // Njbdo la zone l9dima bash n'uppdatiw les compteurs dyal les zones ila tbdlat
            $stmt_old = $pdo->prepare("SELECT zone_id FROM livreurs WHERE id = :id FOR UPDATE");
            $stmt_old->execute([':id' => $id]);
            $old_livreur = $stmt_old->fetch(PDO::FETCH_ASSOC);
            if (!$old_livreur) {
                throw new DomainException('Livreur introuvable.');
            }
            $old_zone_id = $old_livreur['zone_id'];

            $base_upload_path = defined('Cdn_Path_') ? Cdn_Path_ : "../../";
            $dir_avatar  = $base_upload_path . "doc/avatars/";
            $dir_cin     = $base_upload_path . "doc/CIN/";
            $dir_contrat = $base_upload_path . "doc/contrat/";
            $fichier_auto_entrepreneur_dir = $base_upload_path . "doc/Auto Entrepreneur/";

            function uploadFile($fileInputName, $dir, $prefix) {
                if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
                    if (!is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }
                    $tmp_name = $_FILES[$fileInputName]["tmp_name"];
                    $formats = $fileInputName === 'photo_profil' ? ['jpg', 'jpeg', 'png', 'gif'] : ['jpg', 'jpeg', 'png', 'pdf'];
                    $ext = valimexUploadExtension($_FILES[$fileInputName], $formats);
                    if ($ext === null) {
                        throw new DomainException('Fichier importé invalide.');
                    }
                    $name = $prefix . "_" . bin2hex(random_bytes(16)) . "." . $ext;
                    if (move_uploaded_file($tmp_name, $dir . $name)) {
                        return $name;
                    }
                }
                return null;
            }

            $photo_profil = uploadFile('photo_profil', $dir_avatar, 'avatar');
            $fichier_cin = uploadFile('fichier_cin', $dir_cin, 'cin');
            $fichier_contrat = uploadFile('fichier_contrat', $dir_contrat, 'contrat');
            // This legacy upload is not linked to an account column.

            // Bniw requette dyal l'update bchwiya bchwiya (7it chi 7wayj optionnels b7al mdp o les fichiers)
            $sql = "UPDATE livreurs SET 
                    nom_complet = :nom_complet, telephone = :telephone, email = :email, 
                    zone_id = :zone_id, hub_id = :hub_id, adresse = :adresse, cin = :cin, 
                    ice = :ice, nom_banque = :nom_banque, rib = :rib";

            if (!empty($mot_de_passe)) {
                $hashed_password = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                $sql .= ", mot_de_passe = :mot_de_passe";
            }
            if ($photo_profil) $sql .= ", photo_profil = :photo_profil";
            if ($fichier_cin) $sql .= ", fichier_cin = :fichier_cin";
            if ($fichier_contrat) $sql .= ", fichier_contrat = :fichier_contrat";
            if ($fichier_auto_entrepreneur) $sql .= ", fichier_auto_entrepreneur = :fichier_auto_entrepreneur";

            $sql .= " WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':nom_complet', $nom_complet);
            $stmt->bindParam(':telephone', $telephone);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':zone_id', $zone_id, PDO::PARAM_INT);
            $stmt->bindParam(':hub_id', $hub_id, PDO::PARAM_INT);
            $stmt->bindParam(':adresse', $adresse);
            $stmt->bindParam(':cin', $cin);
            $stmt->bindParam(':ice', $ice);
            $stmt->bindParam(':nom_banque', $nom_banque);
            $stmt->bindParam(':rib', $rib);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            if (!empty($mot_de_passe)) $stmt->bindParam(':mot_de_passe', $hashed_password);
            if ($photo_profil) $stmt->bindParam(':photo_profil', $photo_profil);
            if ($fichier_cin) $stmt->bindParam(':fichier_cin', $fichier_cin);
            if ($fichier_contrat) $stmt->bindParam(':fichier_contrat', $fichier_contrat);
            if ($fichier_auto_entrepreneur) $stmt->bindParam(':fichier_auto_entrepreneur', $fichier_auto_entrepreneur);

            $stmt->execute();

            // N'uppdatiw les compteurs dyal les zones ila kan l'admin bdel la zone dyal livreur
            if ($old_zone_id != $zone_id) {
                $update_old_zone = $pdo->prepare("UPDATE zones SET livreurs = (SELECT COUNT(*) FROM livreurs WHERE zone_id = ?) WHERE id = ?");
                $update_old_zone->execute([$old_zone_id, $old_zone_id]);
                
                $update_new_zone = $pdo->prepare("UPDATE zones SET livreurs = (SELECT COUNT(*) FROM livreurs WHERE zone_id = ?) WHERE id = ?");
                $update_new_zone->execute([$zone_id, $zone_id]);
            }

            $pdo->commit();
            message("Le livreur a été modifié avec succès.", "../../Livreurs.php", "success");
        } catch (RuntimeException | DomainException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof DomainException) {
                message($e->getMessage(), $Prev_Page, 'error');
            }
            if ($e->getCode() == 23000) { 
                message("Cette adresse email est déjà utilisée.", $Prev_Page, "error");
            } else {
                message("Une erreur est survenue lors de la modification.", $Prev_Page, "error");
            }
        }
    } else {
        message("Veuillez remplir tous les champs obligatoires.", $Prev_Page, "error");
    }
} else {
    message("Requête non autorisée.", "../../Livreurs.php", "error");
}
?>
