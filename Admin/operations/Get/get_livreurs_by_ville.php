<?php
require "../../Config/config.php";
require '../verify.php';


if (isset($_GET['ville'])) {
    $ville = $_GET['ville'];

    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE type = 'Livreur' AND ville = ?");
    $stmt->execute([$ville]);
    $Livreurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode($Livreurs);
}
?>
