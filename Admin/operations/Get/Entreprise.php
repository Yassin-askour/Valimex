<?php
require __DIR__ . '/../../Config/config.php';
require '../verify.php';

try {
    $sql = "SELECT id, entreprise_Id AS entreprise_Id, client_Id AS client_Id, action_de AS action_de, denomination AS Denomination, tribunal AS Tribunal, forme_juridique AS Forme_Juridique, I_C_E AS I_C_E, R_C AS R_C, I_F AS I_F, dossier_number AS N_Dossier, archive_number AS N_Archive, observation AS observation, status AS status FROM entreprise";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    usort($result, function($a, $b) {
        return $b['id'] <=> $a['id'];
    });
    $data = array("data" => $result);
    $json_data = json_encode($data, JSON_PRETTY_PRINT);
    file_put_contents('../assets/json/Entreprise.json', $json_data);
} catch(PDOException $e) {
    http_response_code(503);
    echo "L’export des entreprises n’est pas disponible.";
}
$pdo = null;
?>
