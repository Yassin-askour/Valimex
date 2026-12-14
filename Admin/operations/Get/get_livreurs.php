<?php
require "../../Config/config.php";
require '../verify.php';


    // $stmt = $pdo->prepare("SELECT id, name FROM users WHERE type = 'Livreur' AND ville = ?");
    $stmt = $pdo->query("SELECT id, nom_complet FROM livreurs WHERE type = 'Ramasser' ORDER BY nom_complet ASC"); // bedel 'livreurs' b smiya s7i7a dyal table dyalek
    $Livreurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode($Livreurs);
?>
