<?php
header('Content-Type: application/json; charset=utf-8');

require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Upload_Security.php';

$ticket_id = isset($_POST['ticket_id']) ? intval($_POST['ticket_id']) : 0;
$avatar_file = $_SESSION['image_profil'] ?? 'default_avatar.png';
$avatar_url = (defined('Cdn_URL_') ? Cdn_URL_ : Cdn_Path_) . "doc/avatars/" . $avatar_file;

if ($ticket_id <= 0 || empty($user_id)) {
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides.']);
    exit;
}

try {
    // Vérifier l'appartenance
    $checkStmt = $pdo->prepare("SELECT id FROM tickets WHERE id = :ticket_id AND vendeur_id = :vendeur_id");
    $checkStmt->execute([':ticket_id' => $ticket_id, ':vendeur_id' => $user_id]);
    
    if ($checkStmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Accès refusé.']);
        exit;
    }

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'upload.']);
        exit;
    }

    $file = $_FILES['file'];
    
    // Extensions 
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $docExtensions = ['pdf', 'xls', 'xlsx', 'csv'];
    
    $ext = valimexUploadExtension($file, array_merge($imageExtensions, $docExtensions));
    if ($ext === null) {
        echo json_encode(['success' => false, 'message' => 'Format non autorisé.']);
        exit;
    }

    $uploadDir = Cdn_Path_ . 'doc/reclamations/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $filename = 'ticket_' . $ticket_id . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
    $physicalPath = $uploadDir . $filename;
    $fileUrl = (defined('Cdn_URL_') ? Cdn_URL_ : Cdn_Path_) . "doc/reclamations/" . $filename;

    if (!move_uploaded_file($file['tmp_name'], $physicalPath)) {
        echo json_encode(['success' => false, 'message' => 'Erreur serveur.']);
        exit;
    }

    $fileNameClean = htmlspecialchars($file['name'], ENT_QUOTES, 'UTF-8');

    // =========== LOGIQUE DE PRÉSENTATION ===========
    if (in_array($ext, $imageExtensions)) {
        // C'est une image : On affiche la photo qui ouvre le Modal au clic
        $contenuHTML = "<img src='{$fileUrl}' alt='{$fileNameClean}' class='chat-image-preview' onclick='openImagePreview(\"{$fileUrl}\")' />";
    } else {
        // C'est un document : On affiche un lien classique
        $contenuHTML = "<a href='{$fileUrl}' target='_blank' class='text-primary text-decoration-underline'><i class='ti ti-file'></i> {$fileNameClean}</a>";
    }

    // Insertion
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO messages (ticket_id, sender_id, sender_type, avatar, contenu, seen, created_at) VALUES (:ticket_id, :sender_id, 'vendeur', :avatar, :contenu, 0, NOW())");
    $stmt->execute([
        ':ticket_id' => $ticket_id,
        ':sender_id' => $user_id,
        ':avatar' => $avatar_url,
        ':contenu' => $contenuHTML
    ]);

    $pdo->prepare("UPDATE tickets SET updated_at = NOW() WHERE id = :ticket_id")->execute([':ticket_id' => $ticket_id]);
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'contenu_html' => valimexVendorViewing()
            ? str_replace($fileUrl, parcelText(valimexSellerPrivateDocPrefix('reclamations')) . $filename, $contenuHTML)
            : $contenuHTML,
        'avatar' => $avatar_url,
        'created_at' => date("d/m H:i")
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if (isset($physicalPath) && is_file($physicalPath)) unlink($physicalPath);
    echo json_encode(['success' => false, 'message' => 'Erreur technique.']);
}
?>
