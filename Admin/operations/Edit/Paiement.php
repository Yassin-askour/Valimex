<?php
require '../verify.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $rib = $_POST['RIB'];
    $swift = $_POST['Swift'];
    $banque = $_POST['banque'];
    
    $oldImageSql = "SELECT attestation_rib FROM users WHERE id = :id";
    $oldImageStmt = $pdo->prepare($oldImageSql);
    $oldImageStmt->bindParam(':id', $user_id);
    $oldImageStmt->execute();
    $oldImage = $oldImageStmt->fetch(PDO::FETCH_ASSOC);

    if (isset($_FILES['attestation_rib']) && $_FILES['attestation_rib']['error'] == UPLOAD_ERR_OK && $oldImage['attestation_rib'] == "") {
        $imgFile = $_FILES['attestation_rib'];
        $imgName = basename($imgFile['name']);
        $imgTmp = $imgFile['tmp_name'];
        $imgSize = $imgFile['size'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        $maxSize = 800 * 1024;
        $imgExt = strtolower(pathinfo($imgName, PATHINFO_EXTENSION));

        if (!in_array($imgExt, $allowedExtensions)) {
            message("Type de fichier non valide. Seuls les formats JPG, PNG et GIF sont autorisés.", "../../Parametre_Paiement", "error");
            exit;
        }

        if ($imgSize > $maxSize) {
            message("La taille du fichier dépasse la limite de 800 Ko.", "../../Parametre_Paiement", "error");
            exit;
        }

        $uploadDir = '../../doc/RIB/';
        $new_attestation_rib_Img_Name = uniqid() . '.' . $imgExt;
        $uploadPath = $uploadDir . $new_attestation_rib_Img_Name;

        if (!move_uploaded_file($imgTmp, $uploadPath)) {
            message("Une erreur s'est produite lors du téléchargement du fichier.", "../../Parametre_Paiement", "error");
            exit;
        }

        $sql = "UPDATE users SET attestation_rib = :attestation_rib WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':attestation_rib', $new_attestation_rib_Img_Name);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
    }

    try {
        $sql = "UPDATE users SET rib = :rib, swift = :swift, banque = :banque WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':rib', $rib);
        $stmt->bindParam(':swift', $swift);
        $stmt->bindParam(':banque', $banque);
        $stmt->bindParam(':id', $user_id);
        if ($stmt->execute()) {
            message("Vos informations ont été mises à jour avec succès", "../../Parametre_Paiement", "success");
        }else {
            message("Il y a une erreur lors de la mise à jour de vos informations", "../../Parametre_Paiement", "error");
        }
    } catch (PDOException $e) {
        message("Il y a une erreur lors de la mise à jour de vos informations", "../../Parametre_Paiement", "error");
    }
} else {
    header("Location: ../dashboard");
}
$pdo = null;
?>
