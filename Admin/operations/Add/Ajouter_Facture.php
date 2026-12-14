<?php
include "../../../Config/config.php";
include "../verify.php";

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['ids']) && is_array($data['ids'])) {
    $ids = $data['ids'];
    $placeholders = rtrim(str_repeat('?,', count($ids)), ',');

    $stmt = $pdo->prepare("SELECT * FROM colis WHERE colis_id IN ($placeholders)");
    if (!$stmt->execute($ids)) {
        $errorInfo = $stmt->errorInfo();
        echo json_encode(['error' => 'خطأ في تنفيذ الاستعلام على جدول الكوليس: ' . $errorInfo[2]]);
        exit();
    }
    $colisData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($colisData)) {
        echo json_encode(['error' => 'خطأ: لم يتم العثور على الكولي الأول باستخدام ID ' . htmlspecialchars($ids[0])]);
        exit();
    }
    $vendeur_name = $colisData[0]['vendeur_name'];
    $vendeur_id = $colisData[0]['vendeur_id'];

    // 2. جلب num_fac
    $stmt = $pdo->prepare("SELECT num_fac FROM general WHERE id = 1");
    if (!$stmt->execute()) {
        $errorInfo = $stmt->errorInfo();
        echo json_encode(['error' => 'خطأ في تنفيذ الاستعلام على جدول general: ' . $errorInfo[2]]);
        exit();
    }
    $generalInfo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$generalInfo) {
        echo json_encode(['error' => 'خطأ: لم يتم العثور على البيانات في جدول general']);
        exit();
    }

    $num_fac = $generalInfo['num_fac'];
    $referance = 'FAC-VL-' . $num_fac;

    // 3. حساب مجموع الأسعار
    $stmt = $pdo->prepare("SELECT SUM(prix) AS total_prix, SUM(tarif) AS total_tarif FROM colis WHERE id IN ($placeholders)");
    if (!$stmt->execute($ids)) {
        $errorInfo = $stmt->errorInfo();
        echo json_encode(['error' => 'خطأ في تنفيذ الاستعلام لحساب الأسعار: ' . $errorInfo[2]]);
        exit();
    }
    $totals = $stmt->fetch(PDO::FETCH_ASSOC);

    $produits_prix = $totals['total_prix'] ?? 0;
    $frait_prix = $totals['total_tarif'] ?? 0;
    $total_prix = $produits_prix - $frait_prix;

    // 4. إدخال الفاتورة
    $stmt = $pdo->prepare("INSERT INTO factures (referance, vendeur_id, vendeur_name, type, statu, colis_ids, produits_prix, frait_prix, total_prix)
        VALUES (:referance, :vendeur_id, :vendeur_name, :type, :statu, :colis_ids, :produits_prix, :frait_prix, :total_prix)");

    $insert = $stmt->execute([
        ':referance'     => $referance,
        ':vendeur_id'    => $vendeur_id,
        ':vendeur_name'  => $vendeur_name,
        ':type'          => 'vente',
        ':statu'         => 'Payé',
        ':colis_ids'     => implode(',', $ids),
        ':produits_prix' => $produits_prix,
        ':frait_prix'    => $frait_prix,
        ':total_prix'    => $total_prix
    ]);

    if ($insert) {
        // 5. تحديث رقم الفاتورة
        $stmt = $pdo->prepare("UPDATE general SET num_fac = num_fac + 1 WHERE id = 1");
        if (!$stmt->execute()) {
            $errorInfo = $stmt->errorInfo();
            echo json_encode(['error' => 'خطأ في تحديث رقم الفاتورة: ' . $errorInfo[2]]);
            exit();
        }
        echo json_encode(['success' => 'تم seges بنجاح!']);
    } else {
        $errorInfo = $stmt->errorInfo();
        echo json_encode(['error' => 'حدث خطأ أثناء إنشاء الفاتورة: ' . $errorInfo[2]]);
    }
} else {
    echo json_encode(['error' => 'لا توجد كوليس محددة.']);
}
?>
