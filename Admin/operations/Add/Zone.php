<?php
include "../../Config/config.php";
include "../verify.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    valimexRequireFormToken('admin-zone-catalog');
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 🛡️ Function لتنقية البيانات
    function clean($data)
    {
        return trim(is_string($data) ? $data : '');
    }

    // 📥 جلب البيانات
    $reference      = clean($_POST['reference'] ?? '');
    $zone_name      = clean($_POST['zone_name'] ?? '');
    $delivery_same  = (int) ($_POST['delivery_same'] ?? 0);
    $delivery_other = (int) ($_POST['delivery_other'] ?? 0);
    $return_same    = (int) ($_POST['return_same'] ?? 0);
    $return_other   = (int) ($_POST['return_other'] ?? 0);
    $delay_min      = (int) ($_POST['delay_min'] ?? 0);
    $delay_max      = (int) ($_POST['delay_max'] ?? 0);
    $code_envoi     = clean($_POST['code_envoi'] ?? '');
    $code_retour    = clean($_POST['code_retour'] ?? '');

    // 🎯 Validation بسيط
    if (empty($zone_name)) {
        message("❌ Nom de la zone obligatoire", $Prev_Page, "error");
    }

    if ($delay_min > $delay_max) {
        message("❌ Délai minimum doit être inférieur au maximum", $Prev_Page, "error");
    }

    try {

        // 🛑 check duplicate (optionnel)
        $check = $pdo->prepare("SELECT id FROM zones WHERE name = ?");
        $check->execute([$zone_name]);

        if ($check->fetchColumn()) {
            message("❌ Zone déjà existante", $Prev_Page, "error");
        }

        // 🧠 Insert
        $sql = "INSERT INTO zones 
        (name, reference, villes_ids, livreurs, statu, frais_livraison_m, frais_livraison_a, frais_retour_m, frais_retour_a, delai_min, delai_max, code_envoie, code_retour)
        VALUES 
        (:name, :reference, '', :livreurs, :statu, :flm, :fla, :frm, :fra, :dmin, :dmax, :code_envoi, :code_retour)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':name'        => $zone_name,
            ':reference'      => $reference, // استعملنا reference هنا
            ':livreurs'    => 0,
            ':statu'       => 'Active',
            ':flm'         => $delivery_same,
            ':fla'         => $delivery_other,
            ':frm'         => $return_same,
            ':fra'         => $return_other,
            ':dmin'        => $delay_min,
            ':dmax'        => $delay_max,
            ':code_envoi'  => $code_envoi,
            ':code_retour' => $code_retour
        ]);

        // ✅ redirect
        message("Succès.", $Prev_Page, "success");
    } catch (PDOException $e) {
        message("❌ Erreur: " . valimexSafeError($e), $Prev_Page, "error");
    }
} else {
    message("❌ Erreur: ", $Prev_Page, "error");
}
