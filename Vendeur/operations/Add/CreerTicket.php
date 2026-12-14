<?php
require "../../Config/config.php";
require '../verify.php';

// ------------------- Nouveau Ticket -------------------

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Redirection sécurisée
    $redirect_page = "../../Support";

    // 1. Nettoyage des données (Protection XSS)
    $Sujet     = htmlspecialchars(trim($_POST['Sujet'] ?? ''), ENT_QUOTES, 'UTF-8');
    $Categorie = htmlspecialchars(trim($_POST['Categorie'] ?? ''), ENT_QUOTES, 'UTF-8');
    $Contenu   = htmlspecialchars(trim($_POST['Contenu'] ?? ''), ENT_QUOTES, 'UTF-8');
    $Colis_id  = htmlspecialchars(trim($_POST['colis_id'] ?? ''), ENT_QUOTES, 'UTF-8');

    // 2. Vérification des champs obligatoires
    if (empty($Sujet) || empty($Contenu) || empty($Categorie) || empty($user_id)) {
        message("⚠️ Merci de remplir tous les champs.", $redirect_page, "error");
    }

    // 3. Optionnel : Si un ID de Colis a été envoyé (depuis la page Colis), on l'ajoute au début du message
    if (!empty($Colis_id)) {
        $Contenu = "<strong>Concerne le colis Réf : " . $Colis_id . "</strong><br><br>" . nl2br($Contenu);
    } else {
        $Contenu = nl2br($Contenu); // Conserver les sauts de ligne pour un bel affichage dans le Chat
    }

    try {
        // ==========================================================
        // DÉBUT DE LA TRANSACTION (Pour garantir l'intégrité)
        // ==========================================================
        $pdo->beginTransaction();

        // 4. Insertion du Ticket
        $stmt = $pdo->prepare("
            INSERT INTO tickets (sujet, categorie, statut, vendeur_id, created_at, updated_at)
            VALUES (:sujet, :categorie, 'Ouvert', :vendeur_id, NOW(), NOW())
        ");
        $stmt->execute([
            ':sujet' => $Sujet,
            ':categorie' => $Categorie,
            ':vendeur_id' => $user_id
        ]);

        $ticket_id = $pdo->lastInsertId();

        // 5. Préparation de l'avatar (Utilisation de la nouvelle session image_profil)
        $avatar_file = $_SESSION['image_profil'] ?? 'default_avatar.png';
        // Note: Assure-toi que la constante Cdn_Path_ ou Cdn_URL_ est bien définie dans ton config.php
        $avatar_url = (defined('Cdn_URL_') ? Cdn_URL_ : Cdn_Path_) . "doc/avatars/" . $avatar_file;

        // 6. Insertion du premier Message
        $stmt2 = $pdo->prepare("
            INSERT INTO messages (ticket_id, sender_id, sender_type, avatar, contenu, seen, created_at)
            VALUES (:ticket_id, :sender_id, 'vendeur', :avatar, :contenu, 0, NOW())
        ");
        $stmt2->execute([
            ':ticket_id' => $ticket_id,
            ':sender_id' => $user_id,
            ':avatar' => $avatar_url,
            ':contenu' => $Contenu
        ]);

        // ==========================================================
        // TOUT S'EST BIEN PASSÉ -> ON VALIDE LA TRANSACTION
        // ==========================================================
        $pdo->commit();

        message("✅ Ticket et message créés avec succès.", $redirect_page, "success");

    } catch (PDOException $e) {
        // En cas d'erreur (ex: problème table messages), on annule aussi la création du ticket
        $pdo->rollBack();
        
        // On enregistre l'erreur dans un fichier de log, mais on n'affiche pas les détails à l'utilisateur
        error_log("Erreur Création Ticket VitLiv : " . valimexSafeError($e));
        message("❌ Une erreur technique est survenue lors de la création du ticket.", $redirect_page, "error");
    }
} else {
    // Si on accède directement à ce fichier par URL (Méthode GET)
    header("Location: ../../Support");
    exit();
}
?>