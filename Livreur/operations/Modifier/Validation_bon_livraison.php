<?php
// require "../../Config/config.php";
// require '../verify.php';


// if ($_SERVER["REQUEST_METHOD"] == "POST") {
//     $bon_livraison = $_POST['bon_livraison'] ?? null;
//     if (!$bon_livraison) {
//         message("Référence de bon invalide.", $Prev_Page, "error");
//         exit;
//     }
//     $sql = "SELECT id FROM bon_sous_livreur WHERE bon_livraison = :bon_livraison AND responsable_id = :livreur_id AND bon_livraison_statu = 'Enregistrer' LIMIT 1";

//     $stmt = $pdo->prepare($sql);
//     $stmt->execute([
//         ':bon_livraison' => $bon_livraison,
//         ':livreur_id' => $user_id
//     ]);

//     $bonRow = $stmt->fetch(PDO::FETCH_ASSOC);

//     if (!$bonRow) {
//         message("Aucun bon Enregistrer trouvé pour ce livreur avec cette référence.", $Prev_Page, "error");
//         exit;
//     }
//     $pdo->beginTransaction();

//     try {
//         $updateBonSql = "UPDATE bon_sous_livreur SET bon_livraison_statu = 'Valide' WHERE bon_livraison = :bon_livraison";
//         $updateBonStmt = $pdo->prepare($updateBonSql);
//         $updateBonStmt->execute([':bon_livraison' => $bon_livraison]);

//         $pdo->commit();
//         message("Bon et colis mis à jour avec succès.", $Prev_Page, "success");
//     } catch (Exception $e) {
//         $pdo->rollBack();
//         message("Erreur lors de la mise à jour : " . $e->getMessage(), $Prev_Page, "error");
//         exit;
//     }
// } else {
//     header("Location: ../dashboard");
//     exit();
// }
