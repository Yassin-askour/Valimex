<?php
include "../../../Config/config.php";
include "../verify.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $livreur_id = $_POST['Livreur'] ?? null;

    if (!$livreur_id) {
        message("Livreur ID est requis.", $Prev_Page, "error");
        exit;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bon_sous_livreur WHERE livreur_id = ? AND (bon_livraison_statu = 'Brouillon' OR bon_livraison_statu = 'En Cours Livraison')");
    $stmt->execute([$livreur_id]);
    $bon_existe = $stmt->fetchColumn();

    if ($bon_existe > 0) {
        message("Il existe déjà un bon pour ce livreur qui n'est pas encore terminé.", $Prev_Page, "warning");
        exit;
    }

    do {
        $Ramdom_Ref = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 10);
        $Bon_Livraison = "BN-LV-" . $Ramdom_Ref . "-SL";
        $Bon_Payment = "BN-PY-" . $Ramdom_Ref . "-SL";
        $Bon_Retour = "BN-RT-" . $Ramdom_Ref . "-SL";
        $Bon_Verification = "BN-VR-" . $Ramdom_Ref . "-SL";

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bon_sous_livreur WHERE bon_livraison = ?");
        $stmt->execute([$Bon_Livraison]);
        $exists = $stmt->fetchColumn();
    } while ($exists);

    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$livreur_id]);
    $livreur = $stmt->fetchColumn();

    if (!$livreur) {
        message("Livreur non trouvé.", $Prev_Page, "error");
        exit;
    }

    $sql = "INSERT INTO bon_sous_livreur (responsable, responsable_id, bon_livraison, bon_payment, bon_retour, bon_verification, livreur_id, livreur) 
            VALUES (:responsable, :responsable_id, :bon_livraison, :bon_payment, :bon_retour, :bon_verification, :livreur_id, :livreur)";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':responsable', $_SESSION['name']);
        $stmt->bindParam(':responsable_id', $user_id);
        $stmt->bindParam(':bon_livraison', $Bon_Livraison);
        $stmt->bindParam(':bon_payment', $Bon_Payment);
        $stmt->bindParam(':bon_retour', $Bon_Retour);
        $stmt->bindParam(':bon_verification', $Bon_Verification);
        $stmt->bindParam(':livreur_id', $livreur_id);
        $stmt->bindParam(':livreur', $livreur);

        if ($stmt->execute()) {
            message("Bon d'affectation ajouté avec succès.", "../../Affectation?bon_livraison=$Bon_Livraison", "success");
        } else {
            message("Échec de l'ajout du bon d'affectation.", $Prev_Page, "error");
        }
    } catch (PDOException $e) {
        message("Erreur : " . valimexSafeError($e), $Prev_Page, "error");
    }
} else {
    message("Requête non autorisée.", $Prev_Page, "error");
}
