<?php
require "../../Config/config.php";
require '../verify.php';
// ------------------- Nouveau Articles -------------------

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $date = new DateTime();
    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
    $formatter->setPattern('EEEE d MMMM y, à HH:mm');
    $creation_date_text = ucfirst($formatter->format($date));
    $statu = "En Attente";
    $parent = null;
    $existingReference = $_POST['Stock'] ?? '';
    if ($existingReference !== '') {
        $parentQuery = $pdo->prepare("SELECT id, title, photo FROM stock
            WHERE stock_id = ? AND vendeur_id = ? AND statu = 'Valide' AND parent_stock_id IS NULL");
        $parentQuery->execute([$existingReference, $user_id]);
        $parent = $parentQuery->fetch(PDO::FETCH_ASSOC);
        if (!$parent) {
            message('Stock d’origine indisponible.', $Prev_Page, 'error');
        }
    }
    $stock_plus = $parent ? 'oui' : 'no';
    $Stock_id = 'VL-ST' . $user_id . strtoupper(bin2hex(random_bytes(6)));
    $parentId = $parent['id'] ?? null;
    $title = $_POST['Titre_Stock'] ?? '';
    $title = $parent['title'] ?? $title;
    $Quantite = filter_var($_POST['Quantite'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    $Commentaire = $_POST['Commentaire'] ?? '';
    if (!is_string($title) || trim($title) === '' || mb_strlen($title) > 255 || !$Quantite) {
        message('Renseignez le titre et une quantité entière supérieure à zéro.', $Prev_Page, 'error');
    }

    function contains_arabic($input)
    {
        return preg_match('/[\x{0600}-\x{06FF}]/u', $input);
    }
    if (contains_arabic($title)) {
        message("Les caractères arabes ne sont pas autorisés.", $Prev_Page, "error");
    }

    if (isset($_FILES['_file1']) && $_FILES['_file1']['error'] == UPLOAD_ERR_OK) {
        $file = $_FILES['_file1'];
        $fileName = basename($file['name']);
        $fileTmp = $file['tmp_name'];
        $fileSize = $file['size'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        $maxSize = 800 * 1024;
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (!in_array($fileExt, $allowedExtensions, true) || $fileSize > $maxSize || @getimagesize($fileTmp) === false) {
            message("Invalid file type. Only JPG, PNG, and GIF are allowed.", $Prev_Page, "error");
            exit;
        }
        $uploadDir = Cdn_Path_ . 'doc/Stock/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $newFileName = uniqid() . '.' . $fileExt;
        $uploadPath = $uploadDir . $newFileName;
        if (!move_uploaded_file($fileTmp, $uploadPath)) {
            message("There was an error uploading the file.", $Prev_Page, "error");
            exit;
        }
    } else {
        $newFileName = $parent['photo'] ?? 'Stock.png';
    }

    // Prepare SQL to insert data into the Articles table 
    $sql = "INSERT INTO stock (stock_id, stock_plus, parent_stock_id, vendeur_id, vendeur_name, vendeur_phone, title, quantites_disponibles, quantites_totale, derniere_quantite_ajoutee, commentaire, photo, statu, creation_date_text)
            VALUES (:stock_id, :stock_plus, :parent_id, :vendeur_id, :vendeur_name, :vendeur_phone, :title, 0, :quantites_totale, :derniere_quantite_ajoutee, :commentaire, :photo, :statu, :creation_date_text)";
    $stmt = $pdo->prepare($sql);

    // Bind parameters
    $stmt->bindParam(':stock_id', $Stock_id);
    $stmt->bindParam(':stock_plus', $stock_plus);
    $stmt->bindValue(':parent_id', $parentId, $parent ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindParam(':vendeur_id', $user_id);
    $stmt->bindValue(':vendeur_name', $nom_store);
    $stmt->bindValue(':vendeur_phone', $_SESSION['telephone'] ?? '');
    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':quantites_totale', $Quantite);
    $stmt->bindParam(':derniere_quantite_ajoutee', $Quantite);
    $stmt->bindParam(':commentaire', $Commentaire);
    $stmt->bindParam(':photo', $newFileName);
    $stmt->bindParam(':statu', $statu);
    $stmt->bindParam(':creation_date_text', $creation_date_text);

    // Execute the query
    if ($stmt->execute()) {
        $sql = "INSERT INTO historique (code, vendeur_id, statu, payment, commentaire, action_par, date_text) 
                VALUES (:code, :vendeur_id, :statu, :payment, :commentaire, :action_par, :date_text)";

        $stmt = $pdo->prepare($sql);
        $action_par = "VitLiv Vendeur :" . $_SESSION["nom_store"];
        $statu = "Entrepote";
        $payment = "Non Payé";

        $stmt->bindParam(':code', $Stock_id);
        $stmt->bindParam(':vendeur_id', $user_id);
        $stmt->bindParam(':statu', $statu);
        $stmt->bindParam(':payment', $payment);
        $stmt->bindParam(':commentaire', $Commentaire);
        $stmt->bindParam(':action_par', $action_par);
        $stmt->bindParam(':date_text', $creation_date_text);
        if ($stmt->execute()) {
            message("Data inserted successfully", $Prev_Page, "success");
        }
    } else {
        message("Error inserting data", $Prev_Page, "error");
    }
}
