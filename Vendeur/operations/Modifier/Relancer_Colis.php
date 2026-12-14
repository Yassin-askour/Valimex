<?php
require "../../Config/config.php";
require '../verify.php';

$date = new DateTime(); // Current date and time
$formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
$formatter->setPattern('EEEE d MMMM y, à HH:mm');
$creation_date_text = ucfirst($formatter->format($date));

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // كنقبلو colis_id القديمة ولا tracking_code الجديدة
    $tracking_code = $_POST['tracking_code'] ?? $_POST['colis_id'] ?? null;
    
    if ($tracking_code) {
        $destinataire  = trim($_POST['destinataire'] ?? '');
        $Phone         = trim($_POST['Phone'] ?? '');
        $client_ville  = trim($_POST['client_ville'] ?? '');
        $Adresse       = trim($_POST['Adresse'] ?? '');
        $commentaire2  = trim($_POST['commentaire2'] ?? '');

        $cityId = valimexLocationId($client_ville);
        if (!$cityId) {
            $name = explode('|', $client_ville, 3)[1] ?? $client_ville;
            $matches = valimexCityIndex(valimexCityCatalog($pdo))[valimexCityKey($name)] ?? [];
            if (count($matches) === 1) $cityId = (int) array_key_first($matches);
        }
        try {
            $city = valimexRequireDeliveryCity($pdo, $cityId);
            $destination = valimexDeliveryCityZone($pdo, $cityId, valimexLocationId(valimexPostText('delivery_zone_id')));
        } catch (DomainException $error) {
            message($error->getMessage(), $Prev_Page, 'error');
        }

        // 1. Mise à jour des données de l'expédition
        $sql = "UPDATE expeditions SET 
                    statut = 'Relancer Vers Un Nouveau Client', 
                    client_name = :client_name, 
                    client_phone = :client_phone, 
                    client_ville = :client_ville, 
                    ville_livraison_id = :ville_livraison_id,
                    zone_livraison_id = :zone_livraison_id,
                    zone_livraison = :zone_livraison,
                    client_adresse = :client_adresse 
                WHERE tracking_code = :tracking_code AND vendeur_id = :owner";
                
        $stmt = $pdo->prepare($sql);
        $updateSuccess = $stmt->execute([
            ':client_name'       => $destinataire,
            ':client_phone'      => $Phone,
            ':client_ville'      => $city['name'],
            ':ville_livraison_id' => $city['id'],
            ':zone_livraison_id' => $destination['id'],
            ':zone_livraison'    => $destination['name'],
            ':client_adresse'    => $Adresse,
            ':tracking_code'     => $tracking_code,
            ':owner'             => $user_id,
        ]);

        if ($updateSuccess && $stmt->rowCount() === 1) {
            $action_par = "VitLiv Vendeur : " . $_SESSION["nom_store"];

            // 2. Enregistrement dans l'historique
            $sql_hist = "INSERT INTO historique (code, vendeur_id, statu, action_par, date_text, commentaire) VALUES (:code, :vendeur_id, :statut, :action_par, :date_text, :commentaire)";
            $stmt_hist = $pdo->prepare($sql_hist);
            
            $stmt_hist->execute([
                ':code'        => $tracking_code,
                ':vendeur_id'  => $user_id,
                ':statut'      => 'Relancer Vers Un Nouveau Client',
                ':action_par'  => $action_par,
                ':date_text'   => $creation_date_text,
                ':commentaire' => $commentaire2
            ]);

            message("Le statut de l'expédition a été mis à jour avec succès", $Prev_Page, "success");
        } else {
            message("Erreur lors de la mise à jour du statut de l'expédition", $Prev_Page, "error");
        }
    } else {
        message("Code d'expédition invalide", $Prev_Page, "error");
    }
} else {
    header("Location: $Prev_Page");
    exit();
}
?>
