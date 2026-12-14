<?php
require "../../Config/config.php";
require "../verify.php";
header('Content-Type: text/html; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $html = $_POST['html_data'] ?? '';

    if (empty($html)) {
        die("⚠️ المرجو لصق كود HTML أولا.");
    }

    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML($html);
    libxml_clear_errors();

    $xpath = new DOMXPath($dom);
    $colis_elements = $xpath->query("//div[contains(@class,'each-parcel-box')]");
    $colis_list = [];

    foreach ($colis_elements as $box) {
        // 🟢 استخراج الكود
        $code_node = $xpath->query(".//b/i[@class='bx bx-box']/parent::b", $box)->item(0);
        $code = '';
        if ($code_node) {
            $code_text = trim($code_node->textContent);
            $code = preg_replace('/.*?([A-Z0-9\-]+)$/', '$1', $code_text);
        }

        // 🟢 استخراج باقي المعلومات
        $li_items = $xpath->query(".//div[@class='card-body']//ul/li", $box);
        $client_name = '';
        $prix = 0;

        if ($li_items->length > 0) {
            $first_li = $li_items->item(0);
            $price_node = $xpath->query(".//b", $first_li)->item(0);

            if ($price_node) {
                preg_match('/([0-9.,]+)/', $price_node->textContent, $m);
                if (isset($m[1])) {
                    $prix = floatval(str_replace(',', '.', $m[1]));
                }

                $clone = clone $first_li;
                foreach ($xpath->query(".//b", $clone) as $b) {
                    $b->parentNode->removeChild($b);
                }
                $client_name = trim($clone->textContent);
            } else {
                $client_name = trim($first_li->textContent);
                preg_match('/([0-9.,]+)\s*DH/', $client_name, $price_match);
                if (isset($price_match[1])) {
                    $prix = floatval(str_replace(',', '.', $price_match[1]));
                    $client_name = preg_replace('/\(?.*?DH\)?/', '', $client_name);
                }
            }
        }

        $client_phone = trim($li_items->item(1)->textContent ?? '');
        $client_ville = trim($li_items->item(2)->textContent ?? '');
        $client_quartier = trim($li_items->item(3)->textContent ?? '');
        $client_adresse = trim($li_items->item(4)->textContent ?? '');
        $commentaire = trim($li_items->item(5)->textContent ?? '');

        $colis_list[] = [
            'code' => $code,
            'client_name' => $client_name,
            'client_phone' => $client_phone,
            'client_ville' => $client_ville,
            'client_quartier' => $client_quartier,
            'client_adresse' => $client_adresse,
            'prix' => $prix,
            'commentaire' => $commentaire
        ];
    }

    // 🟢 إعداد التاريخ
    $date = new DateTime();
    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
    $formatter->setPattern('EEEE d MMMM y, à HH:mm');
    $creation_date_text = ucfirst($formatter->format($date));

    // 🟢 تجهيز الـ SQL
    $sql = "INSERT INTO colis (colis_id, vendeur_id, vendeur_phone, vendeur_name, title, quantites, prix, client_name, client_phone, client_ville, client_quartier, client_adresse, commentaire, statu, photo, creation_date_text, frais_livreur)
            VALUES (:colis_id, :vendeur_id, :vendeur_phone, :vendeur_name, :title, :quantites, :prix, :client_name, :client_phone, :client_ville, :client_quartier, :client_adresse, :commentaire, :statu, :photo, :creation_date_text, :frais_livreur)";
    $stmt_insert = $pdo->prepare($sql);

    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM colis WHERE colis_id = ?");
    $frais_livreur = 10;
    $statu = "En Attente";

    $added = [];
    $duplicates = [];

    foreach ($colis_list as $c) {
        // تحقق واش الكود كاين من قبل
        $check_stmt->execute([$c['code']]);
        $exists = $check_stmt->fetchColumn();

        if ($exists) {
            $duplicates[] = $c['code'];
            continue; // نتجاوز الإدخال
        }

        // إدخال جديد
        $stmt_insert->execute([
            ':colis_id' => $c['code'],
            ':vendeur_id' => $user_id,
            ':vendeur_phone' => $_SESSION['phone'],
            ':vendeur_name' => $_SESSION['username'],
            ':title' => 'Produit',
            ':quantites' => 1,
            ':prix' => $c['prix'],
            ':client_name' => $c['client_name'],
            ':client_phone' => $c['client_phone'],
            ':client_ville' => $c['client_ville'],
            ':client_quartier' => $c['client_quartier'],
            ':client_adresse' => $c['client_adresse'],
            ':commentaire' => $c['commentaire'],
            ':statu' => $statu,
            ':photo' => 'product.png',
            ':creation_date_text' => $creation_date_text,
            ':frais_livreur' => $frais_livreur
        ]);

        $added[] = $c['code'];
    }

    // 🟢 تحضير الرسالة النهائية
    if (!empty($added)) {
        $msg = "Les colis ont été ajoutés avec succès.";
    }
    if (!empty($duplicates)) {
        $msg = "Colis déjà existants (non ajoutés) : " . implode(', ', $duplicates);
    }

    message($msg, $Prev_Page, "success");
}
?>
