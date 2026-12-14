<?php
// 1. Dire au navigateur qu'on renvoie du JSON
header('Content-Type: application/json; charset=utf-8');

require "../../Config/config.php";
require '../verify.php';

// Sécurisation de l'entrée en forçant le format numérique (entier)
$ticket_id = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

if ($ticket_id <= 0) {
    echo json_encode([]);
    exit;
}

try {
    // 2. SÉCURITÉ EXTRÊME : Vérifier que ce ticket appartient BIEN au vendeur connecté
    $checkStmt = $pdo->prepare("SELECT id FROM tickets WHERE id = :ticket_id AND vendeur_id = :vendeur_id");
    $checkStmt->execute([
        ':ticket_id' => $ticket_id,
        ':vendeur_id' => $user_id
    ]);
    
    if ($checkStmt->rowCount() === 0) {
        // Tentative de piratage ou ticket inexistant : on bloque l'accès !
        echo json_encode(['error' => 'Accès refusé. Ce ticket ne vous appartient pas.']);
        exit;
    }

    // 3. UX (Expérience Utilisateur) : Mettre à jour le statut "Vu"
    // Le vendeur vient d'ouvrir le chat, on marque les messages du support comme "lus"
    $updateSeen = $pdo->prepare("UPDATE messages SET seen = 1 WHERE ticket_id = :ticket_id AND sender_type = 'support' AND seen = 0");
    $updateSeen->execute([':ticket_id' => $ticket_id]);

    // 4. Récupérer les messages avec un formatage propre de la date (Ex: 21/05 14:30)
    $stmt = $pdo->prepare("
        SELECT 
            id, 
            sender_type, 
            impersonated_by_admin_id IS NOT NULL AS admin_sent,
            avatar, 
            contenu, 
            seen, 
            DATE_FORMAT(created_at, '%d/%m %H:%i') as created_at 
        FROM messages 
        WHERE ticket_id = :ticket_id 
        ORDER BY created_at ASC
    ");
    $stmt->execute([':ticket_id' => $ticket_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (valimexVendorViewing()) {
        $attachmentPrefix = parcelText(valimexSellerPrivateDocPrefix('reclamations'));
        foreach ($messages as &$message) {
            $message['contenu'] = str_replace(Cdn_URL_ . 'doc/reclamations/', $attachmentPrefix, $message['contenu']);
        }
        unset($message);
    }

    // Envoyer les données au JavaScript
    echo json_encode($messages);

} catch (PDOException $e) {
    // 5. Ne jamais afficher les erreurs SQL dans le JSON (pour ne pas bloquer le JS ni aider les hackers)
    error_log("Erreur GetMessages VitLiv : " . valimexSafeError($e));
    echo json_encode(['error' => 'Erreur technique sur le serveur.']);
}
?>
