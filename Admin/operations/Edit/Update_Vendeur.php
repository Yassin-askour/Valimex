<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Upload_Security.php';

// 🔴 IMPORTANT : Empêcher PHP d'afficher les erreurs en HTML
error_reporting(E_ALL);
ini_set('display_errors', 0);  // 0 en production, 1 pour debug temporairement
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_POST['id']) || empty($_POST['id'])) {
        echo json_encode(['status' => 'error', 'message' => 'ID du vendeur introuvable.']);
        exit;
    }
    $id = intval($_POST['id']);
    
    // Récupération des champs
    $nom_complet = $_POST['nom_complet'] ?? '';
    $nom_store = $_POST['nom_store'] ?? '';
    $email = $_POST['email'] ?? '';
    $telephone = $_POST['telephone'] ?? '';
    $type_vendeur = $_POST['type_vendeur'] ?? '';
    $site_web = $_POST['site_web'] ?? null;
    $ville_ramassage = $_POST['ville_ramassage'] ?? null;
    $zone_ramassage = $_POST['zone_ramassage'] ?? null;
    $adresse_complete = $_POST['adresse_complete'] ?? null;
    $cin = $_POST['cin'] ?? null;
    $banque = $_POST['banque'] ?? null;
    $rib = $_POST['rib'] ?? null;
    $swift = $_POST['swift'] ?? null;
    $statut_compte = $_POST['statut_compte'] ?? 'non_verifie';
    $statut_cin = $_POST['statut_cin'] ?? 'non_verifie';
    $statut_rib = $_POST['statut_rib'] ?? 'non_verifie';
    $frais_livraison_defaut = floatval($_POST['frais_livraison_defaut'] ?? 0);
    
    // ✅ CORRECTION : Gérer proprement le cas où aucun ramasseur n'est sélectionné
    $ramasseur_name = null;
    $ramasseur_id = null;
    if (!empty($_POST['ramasseur_name'])) {
        $parts = array_map('trim', explode('|', $_POST['ramasseur_name'], 2));
        $ramasseur_name = $parts[0] ?? null;
        $ramasseur_id = isset($parts[1]) ? intval($parts[1]) : null;
    }

    try {
        $sql = "UPDATE vendeurs SET 
                nom_complet = ?, nom_store = ?, email = ?, telephone = ?, type_vendeur = ?, 
                site_web = ?, ville_ramassage = ?, zone_ramassage = ?, adresse_complete = ?, 
                cin = ?, banque = ?, rib = ?, swift = ?, statut_compte = ?, 
                statut_cin = ?, statut_rib = ?, frais_livraison_defaut = ?, ramasseur_name = ?, ramasseur_id = ?
                WHERE id = ?";
                
        $params = [
            $nom_complet, $nom_store, $email, $telephone, $type_vendeur,
            $site_web, $ville_ramassage, $zone_ramassage, $adresse_complete,
            $cin, $banque, $rib, $swift, $statut_compte,
            $statut_cin, $statut_rib, $frais_livraison_defaut, $ramasseur_name, $ramasseur_id,
            $id
        ];

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        // Mise à jour du mot de passe
        if (!empty($_POST['password'])) {
            $hashed_pwd = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmtPwd = $pdo->prepare("UPDATE vendeurs SET password = ? WHERE id = ?");
            $stmtPwd->execute([$hashed_pwd, $id]);
        }

        // Fonction d'upload
        function uploadFile($fileInputName, $dbColumnName, $id, $pdo, $uploadDir) {
            if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
                
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $formats = $dbColumnName === 'image_profil' ? ['jpg', 'jpeg', 'png', 'gif'] : ['jpg', 'jpeg', 'png', 'pdf'];
                $ext = valimexUploadExtension($_FILES[$fileInputName], $formats);
                if ($ext === null) {
                    throw new DomainException('Le document importé est invalide.');
                }
                $newName = $dbColumnName . "_" . $id . "_" . time() . "." . $ext;
                $destination = $uploadDir . $newName;
                
                if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $destination)) {
                    $stmtFile = $pdo->prepare("UPDATE vendeurs SET `$dbColumnName` = ? WHERE id = ?");
                    $stmtFile->execute([$newName, $id]);
                }
            }
        }

        uploadFile('image_profil', 'image_profil', $id, $pdo, Cdn_Path_ . '/doc/avatars/');
        uploadFile('cin_image', 'cin_image', $id, $pdo, Cdn_Path_ . '/doc/CIN/');
        uploadFile('attestation_rib', 'attestation_rib', $id, $pdo, Cdn_Path_ . '/doc/RIB/');

        echo json_encode(['status' => 'success', 'message' => 'Les informations du vendeur ont été mises à jour avec succès.']);

    } catch (PDOException | DomainException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Erreur SQL : ' . valimexSafeError($e)]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Méthode non autorisée.']);
}
?>
