<?php
// 1. Déclarer qu'on renvoie du JSON
header('Content-Type: application/json; charset=utf-8');

require "../../Config/config.php";
require '../verify.php';

// 2. Nettoyage des paramètres d'entrée
$ticket_id = isset($_POST['ticket_id']) ? intval($_POST['ticket_id']) : 0;
$contenu   = isset($_POST['contenu']) ? trim($_POST['contenu']) : '';

// 3. Avatar de la session (Adapté à la nouvelle session)
$avatar_file = $_SESSION['image_profil'] ?? 'default_avatar.png';
$avatar_url = (defined('Cdn_URL_') ? Cdn_URL_ : Cdn_Path_) . "doc/avatars/" . $avatar_file;

if ($ticket_id <= 0 || empty($contenu) || empty($user_id)) {
    echo json_encode(['success' => false, 'message' => 'Données invalides ou message vide.']);
    exit;
}

try {
    // 4. SÉCURITÉ : Vérifier que ce ticket appartient bien au vendeur
    $checkStmt = $pdo->prepare("SELECT id FROM tickets WHERE id = :ticket_id AND vendeur_id = :vendeur_id");
    $checkStmt->execute([
        ':ticket_id' => $ticket_id,
        ':vendeur_id' => $user_id
    ]);
    
    if ($checkStmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Accès refusé.']);
        exit;
    }

    // 5. Nettoyage du contenu (Protection XSS + Sauts de ligne)
    $contenuClean = nl2br(htmlspecialchars($contenu, ENT_QUOTES, 'UTF-8'));

    // 6. Insertion avec Transaction
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO messages (ticket_id, sender_id, sender_type, avatar, contenu, seen, created_at) VALUES (:ticket_id, :sender_id, 'vendeur', :avatar, :contenu, 0, NOW())");
    $stmt->execute([
        ':ticket_id' => $ticket_id,
        ':sender_id' => $user_id,
        ':avatar'    => $avatar_url,
        ':contenu'   => $contenuClean
    ]);

    // Mettre à jour l'heure du ticket pour qu'il remonte chez l'Admin
    $updateTicket = $pdo->prepare("UPDATE tickets SET updated_at = NOW() WHERE id = :ticket_id");
    $updateTicket->execute([':ticket_id' => $ticket_id]);

    $pdo->commit();

    // 7. Retourner la réponse JSON correcte au JS
    echo json_encode([
        'success'    => true,
        'avatar'     => $avatar_url,
        'created_at' => date("d/m H:i") // Même format que GetMessages
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur AddMessage VitLiv : " . valimexSafeError($e));
    echo json_encode(['success' => false, 'message' => 'Erreur technique.']);
}
?>