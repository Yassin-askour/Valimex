<?php
require "Config/config.php";
require 'operations/verify.php';
try {
    // Les villes w les zones li 3titini
    $villes_data = [
        ["Casablanca", "CAS"], ["Errahma", "CAS"], ["Bouskoura", "CAS"], ["Dar Bouaza", "CAS"], ["Tite Mellil", "CAS"],
        ["Marrakech", "MA-1"], ["Tamansourt", "MA-1"], ["Youssoufia", "MA-1"], ["Ourika", "MA-1"], ["Tahannaout", "MA-1"]
    ];

    // Les données bach nkhlto dakchi w yban wa9i3i
    $status_list = ['Brouillon', 'En Attente', 'En Cours Livraison', 'Livré', 'Refusé', 'Retour Entrepot', 'Annulé'];
    $products = ['Usb', 'Usb 2', 'Lamp', 'Headphones', 'Smartwatch', 'Powerbank', 'Casque', 'Chargeur'];
    $names = ['Merouan', 'Adil', 'Aicha', 'Walid', 'Nadia', 'Karim', 'Fatima', 'Youssef', 'Chaymae', 'Hassan'];
    
    $inserted_count = 0;

    for ($i = 0; $i < 200; $i++) {
        // 1. Khtar ville w zone 3chwa2iya
        $ville_rand = $villes_data[array_rand($villes_data)];
        $ville = $ville_rand[0];
        $zone = $ville_rand[1];
        
        // 2. Khtar code suivi 3chwa2i (B7al: VL-CAS-8HD7F3G)
        $random_string = strtoupper(substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 8));
        $colis_id = "VL-" . $zone . "-" . $random_string;
        
        // 3. Khtar statu w prix
        $statu = $status_list[array_rand($status_list)];
        $payment = ($statu === 'Livré') ? 'Payé' : 'Non Payé';
        $title = $products[array_rand($products)];
        $prix = rand(100, 400); // Prix bin 100 w 400 Dh
        
        // 4. Ma3lomat l-klyan
        $client_name = $names[array_rand($names)];
        $client_phone = "06" . rand(10000000, 99999999);
        $adresse = "Adresse de test " . $ville;
        
        // 5. Date 3chwa2iya f 30 yom li fatat (Bach t-testi l-filtre dyal date "Le mois dernier" w "30 derniers jours")
        $random_days = rand(0, 30);
        $date_str = date("Y-m-d H:i:s", strtotime("-$random_days days"));
        
        // 6. SQL Query (Mtawba b nfs t-tartib dyal l-colonnes li 3titini)
        $sql = "INSERT INTO colis VALUES (
            NULL, '$colis_id', NULL, NULL, NULL, NULL, NULL, NULL, 
            22, 'ForceLog', NULL, '0520026870', 0, NULL, 0, 
            'product.png', '$statu', NULL, '$payment', 0, 
            '$title', 1, $prix, 35, 0, 10, 
            '$client_name', '$client_phone', '$ville', '$ville', '$adresse', 
            'no', 'oui', 'no', 'oui', NULL, '$zone', NULL, 
            0, 0, 0, 0, 0, NULL, 
            '$date_str', '$date_str', 'Généré automatiquement'
        )";

        $pdo->query($sql);
        $inserted_count++;
    }

    echo "<h3>Mabrouk! $inserted_count Colis tzadou b naja7 f la base de données.</h3>";
    echo "<p>T9der daba tarje3 l-page dyal Liste des Colis w t-testi les filtres dyal Date, Statut w Ville.</p>";

} catch (Exception $e) {
    echo "Aji w9a3 mochkil: " . valimexSafeError($e);
}
?>