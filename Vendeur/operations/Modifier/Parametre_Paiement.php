<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Upload_Security.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Page de redirection sécurisée
    $redirect_page = "../../Parametre_Paiement";

    // 1. Nettoyage des données (Protection XSS et formatage)
    // On garde uniquement les chiffres et espaces pour le RIB
    $rib = preg_replace('/[^0-9\s]/', '', trim($_POST['RIB'] ?? '')); 
    $swift = htmlspecialchars(trim($_POST['Swift'] ?? ''), ENT_QUOTES, 'UTF-8');
    $banque = htmlspecialchars(trim($_POST['banque'] ?? ''), ENT_QUOTES, 'UTF-8');
    
    // 2. Préparation de la requête de base
    $sql_update = "UPDATE vendeurs SET rib = :rib, swift = :swift, banque = :banque";
    $params = [
        ':rib' => $rib,
        ':swift' => $swift,
        ':banque' => $banque,
        ':id' => $user_id
    ];

    // 3. Récupérer l'ancienne attestation pour la supprimer plus tard si besoin
    $stmt_old = $pdo->prepare("SELECT attestation_rib FROM vendeurs WHERE id = :id");
    $stmt_old->execute([':id' => $user_id]);
    $old_data = $stmt_old->fetch(PDO::FETCH_ASSOC);

    // 4. Traitement du fichier (Attestation RIB)
    // On a enlevé la condition qui bloquait le changement d'image
    if (isset($_FILES['attestation_rib']) && $_FILES['attestation_rib']['error'] == UPLOAD_ERR_OK) {
        $file = $_FILES['attestation_rib'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf']; // Ajout du format PDF
        $maxSize = 2000 * 1024; // Augmenté à 2 Mo pour les PDF/Scans de bonne qualité

        if (valimexUploadExtension($file, $allowedExtensions) === null) {
            message("Format non valide. Seuls les JPG, PNG et PDF sont autorisés.", $redirect_page, "error");
        }

        if ($file['size'] > $maxSize) {
            message("Le fichier dépasse la limite de 2 Mo.", $redirect_page, "error");
        }

        $uploadDir = Cdn_Path_ . 'doc/rib/';
        // Créer le dossier s'il n'existe pas encore
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $newFileName = 'rib_' . $user_id . '_' . uniqid() . '.' . $ext;
        $uploadPath = $uploadDir . $newFileName;

        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            // Supprimer l'ancien fichier du serveur s'il existe (pour libérer de l'espace)
            if (!empty($old_data['attestation_rib']) && file_exists($uploadDir . $old_data['attestation_rib'])) {
                unlink($uploadDir . $old_data['attestation_rib']);
            }

            // Ajouter le nouveau fichier à la requête SQL ET réinitialiser le statut
            $sql_update .= ", attestation_rib = :attestation_rib, statut_rib = 'non_verifie'";
            $params[':attestation_rib'] = $newFileName;
        } else {
            message("Erreur lors de l'enregistrement de l'attestation.", $redirect_page, "error");
        }
    }

    // 5. Finaliser et exécuter la requête SQL
    $sql_update .= " WHERE id = :id";

    try {
        $stmt = $pdo->prepare($sql_update);
        $stmt->execute($params);
        
        message("Vos informations bancaires ont été mises à jour avec succès.", $redirect_page, "success");
} catch (PDOException $e) {
        message(valimexSafeError($e), $redirect_page, 'error');
    }

} else {
    // Redirection si accès direct sans formulaire
    header("Location: ../../dashboard");
    exit();
}
?>
