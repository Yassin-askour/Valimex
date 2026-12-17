<?php
require "../../Config/config.php";
require '../verify.php';
valimexRequireFormToken('admin-parcel-batch');

function getFirstCharacters($ville)
{
    $ville = strtoupper(preg_replace("/[^a-zA-Z\s]/", "", trim($ville)));
    if (ctype_alpha(substr($ville, 0, 3))) {
        return substr($ville, 0, 3);
    }
    return strtoupper(substr($ville, 0, 1) . substr(strstr($ville, " "), 1, 1));
}

function jsonResponse($status, $message)
{
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}


/**
 * Sauvegarder les Modifications
 */
function Sauvegarder(
    $data,
    string $statut,
    PDO $pdo,
    int $CountColis
) {
    $uniq_id = valimexPostText("uniqid");
    $publish = parcelStatusCode($statut) === "created";
    if (!$uniq_id) {
        jsonResponse('error', "Identifiant unique manquant.");
    }

    try {
        $pdo->beginTransaction();
        $stmtLot = $pdo->prepare('SELECT statu, vendeur_id FROM multi_colis WHERE uniq_id = ? FOR UPDATE');
        $stmtLot->execute([$uniq_id]);
        $lot = $stmtLot->fetch(PDO::FETCH_ASSOC);
        if (!$lot) throw new DomainException('Lot de colis indisponible.');
        if ($lot['statu'] === 'Validé' && $publish) {
            $pdo->commit();
            jsonResponse('redirect', 'Ce lot a déjà été validé.');
        }
        if (!in_array(parcelStatusCode($lot['statu']), ['draft','import_edit'], true)) {
            throw new DomainException('Ce lot a déjà quitté la préparation.');
        }
        if (!ctype_digit($lot['vendeur_id'])) throw new DomainException('Le vendeur historique de ce lot ne peut pas être identifié.');
        $findSeller = $pdo->prepare('SELECT id, nom_store, telephone FROM vendeurs WHERE id = ?');
        $findSeller->execute([(int) $lot['vendeur_id']]);
        $seller = $findSeller->fetch(PDO::FETCH_ASSOC);
        if (!$seller) throw new DomainException('Vendeur du lot introuvable.');
        $Vendeur_id = $seller['id'];
        $nom_store = $seller['nom_store'];
        $Vendeur_telephone = $seller['telephone'];
        $lock = $pdo->prepare('SELECT tracking_code, status_code, vendeur_id, is_archive FROM expeditions WHERE multi_colis_id = ? FOR UPDATE');
        $lock->execute([$uniq_id]);
        $existing = [];
        foreach ($lock->fetchAll(PDO::FETCH_ASSOC) as $parcel) {
            if ((int) $parcel['is_archive'] !== 0) throw new DomainException('Restaurez les colis archivés avant de modifier ce lot.');
            if ((int) $parcel['vendeur_id'] !== (int) $Vendeur_id || !in_array($parcel['status_code'], ['draft','import_edit'], true)) {
                throw new DomainException('Un colis de ce lot a déjà quitté la préparation.');
            }
            $existing[$parcel['tracking_code']] = true;
        }

        // Si tous les colis ont été supprimés
        if ($CountColis == 0) {
            $pdo->prepare("DELETE FROM expeditions WHERE is_archive = 0 AND multi_colis_id = ?")->execute([$uniq_id]);
            $pdo->prepare("DELETE FROM multi_colis WHERE uniq_id = ?")->execute([$uniq_id]);
            $pdo->commit();
            jsonResponse('redirect', "Tous les colis ont été supprimés. L'enregistrement a été complètement effacé.");
        }

        $submitted_ids = [];
        $colis_id_array = $_POST['Colis_Id'] ?? [];
        foreach ($colis_id_array as $cid) {
            if ($cid !== 'NEW' && !empty(trim($cid))) {
                $cid = trim($cid);
                if (!isset($existing[$cid]) || in_array($cid, $submitted_ids, true)) {
                    throw new DomainException('Un colis ne correspond pas à ce lot. Rechargez la page.');
                }
                $submitted_ids[] = $cid;
            }
        }

        // Supprimer les expéditions retirées (corbeille)
        if (!empty($submitted_ids)) {
            $placeholders = implode(',', array_fill(0, count($submitted_ids), '?'));
            $stmtDel = $pdo->prepare("DELETE FROM expeditions WHERE is_archive = 0 AND multi_colis_id = ? AND tracking_code NOT IN ($placeholders)");
            $params = array_merge([$uniq_id], $submitted_ids);
            $stmtDel->execute($params);
        } else {
            $pdo->prepare("DELETE FROM expeditions WHERE is_archive = 0 AND multi_colis_id = ?")->execute([$uniq_id]);
        }

        $cityMatches = valimexCityIndex(valimexCityCatalog($pdo));
        $stmtInsert = $pdo->prepare("INSERT INTO expeditions (tracking_code, multi_colis_id, vendeur_id, vendeur_name, vendeur_phone, statut, title, quantites, prix, client_name, client_phone, client_ville, zone_livraison_id, ville_livraison_id, client_quartier, client_adresse, is_fragile, is_ouvrable, is_echange, is_essayage, commentaire, stock_code)
            VALUES (:tracking_code, :mid, :vid, :vname, :vphone, :statut, :title, :qte, :prix, :cname, :cphone, :cville, :zone_livraison_id, :ville_livraison_id, :cquartier, :cadresse, :is_fragile, :is_ouvrable, :is_echange, :is_essayage, :comment, :stock_code)");

        $stmtUpdate = $pdo->prepare("UPDATE expeditions SET 
            title = :title, quantites = :qte, prix = :prix, client_name = :cname, client_phone = :cphone, 
            client_ville = :cville, zone_livraison_id = :zone_livraison_id, ville_livraison_id = :ville_livraison_id, client_quartier = :cquartier, 
            client_adresse = :cadresse, is_fragile = :is_fragile, is_ouvrable = :is_ouvrable, 
            is_echange = :is_echange, is_essayage = :is_essayage, commentaire = :comment, stock_code = :stock_code, statut = :statut
            WHERE tracking_code = :tracking_code AND multi_colis_id = :mid AND vendeur_id = :vid");

        // ✅ RECALCUL TOTAL PRIX CÔTÉ SERVEUR
        $totalProduitPrix = 0;

        foreach (array_slice($data, 1) as $index => $row) {
            $colis_id = trim($colis_id_array[$index] ?? 'NEW');
            $is_new = ($colis_id === 'NEW' || empty($colis_id));

            $required = [$row[1] ?? '', $row[2] ?? 1, $row[3] ?? '', $row[5] ?? '', $row[6] ?? '', $row[7] ?? ''];
            if ($publish && in_array('', array_map('trim', $required), true)) {
                $pdo->rollBack();
                jsonResponse('error', "Certains champs obligatoires sont manquants à la ligne " . ($index + 1) . ".");
            }

            $ville_name = trim($_POST['ville_name'][$index] ?? '');
            if (!$ville_name && $publish) {
                $pdo->rollBack();
                jsonResponse('error', "Le champ 'Ville' est obligatoire à la ligne " . ($index + 1) . ".");
            }

            $matches = array_values($cityMatches[valimexCityKey($ville_name)] ?? []);
            if (count($matches) > 1) {
                $pdo->rollBack();
                jsonResponse('error', 'La ville de la ligne ' . ($index + 1) . ' correspond à plusieurs zones. Choisissez son identifiant dans le formulaire de colis individuel.');
            }
            $ville = $matches[0] ?? null;

            if (!$ville && $publish) {
                $pdo->rollBack();
                jsonResponse('error', "La ville '{$ville_name}' n'est pas reconnue. Vérifiez les noms saisis.");
            }
            if (!$ville) $ville = [];

            $is_ouvrable = (strtolower(trim($row[10] ?? 'oui')) === 'oui') ? 1 : 0;
            $is_echange  = (strtolower(trim($row[11] ?? 'non')) === 'oui') ? 1 : 0;
            $is_fragile  = (strtolower(trim($row[12] ?? 'non')) === 'oui') ? 1 : 0;
            $is_essayage = (strtolower(trim($row[13] ?? 'oui')) === 'oui') ? 1 : 0;
            $prix_val    = isset($row[3]) ? floatval(str_replace(['Dh', 'DH', 'dh', ' ', ','], ['', '', '', '', '.'], $row[3])) : 0;

            // ✅ Accumuler le prix total
            $totalProduitPrix += $prix_val;

            if ($is_new) {
                $tracking_code = '';
                $villeCode = !empty($ville_name) ? ($ville["reference"] ?? getFirstCharacters($ville_name)) : 'XXX';
                do {
                    $tracking_code = "VL-" . $villeCode . $Vendeur_id . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWYZ0123456789'), 0, 6);
                    $check = $pdo->prepare("SELECT COUNT(*) FROM expeditions WHERE tracking_code = :id");
                    $check->execute([':id' => $tracking_code]);
                } while ($check->fetchColumn() > 0);

                $stmtInsert->execute([
                    ':tracking_code'     => $tracking_code,
                    ':mid'               => $uniq_id,
                    ':vid'               => $Vendeur_id,
                    ':vname'             => $nom_store,
                    ':vphone'            => $Vendeur_telephone,
                    ':statut'            => $statut,
                    ':title'             => $row[1] ?? '',
                    ':qte'               => $row[2] ?? 0,
                    ':prix'              => $prix_val,
                    ':cname'             => $row[5] ?? '',
                    ':cphone'            => $row[6] ?? '',
                    ':cville'            => $ville['name'] ?? $ville_name,
                    ':zone_livraison_id' => valimexDraftDeliveryZoneId($ville),
                    ':ville_livraison_id'=> $ville['id'] ?? null,
                    ':cquartier'         => $row[8] ?? '',
                    ':cadresse'          => $row[9] ?? '',
                    ':is_fragile'        => $is_fragile,
                    ':is_ouvrable'       => $is_ouvrable,
                    ':is_echange'        => $is_echange,
                    ':is_essayage'       => $is_essayage,
                    ':comment'           => $row[14] ?? '',
                    ':stock_code'        => $ville["reference"] ?? '',
                ]);
            } else {
                $tracking_code = $colis_id;
                $stmtUpdate->execute([
                    ':tracking_code'     => $tracking_code,
                    ':mid'               => $uniq_id,
                    ':vid'               => $Vendeur_id,
                    ':statut'            => $statut,
                    ':title'             => $row[1] ?? '',
                    ':qte'               => $row[2] ?? 0,
                    ':prix'              => $prix_val,
                    ':cname'             => $row[5] ?? '',
                    ':cphone'            => $row[6] ?? '',
                    ':cville'            => $ville['name'] ?? $ville_name,
                    ':zone_livraison_id' => valimexDraftDeliveryZoneId($ville),
                    ':ville_livraison_id'=> $ville['id'] ?? null,
                    ':cquartier'         => $row[8] ?? '',
                    ':cadresse'          => $row[9] ?? '',
                    ':is_fragile'        => $is_fragile,
                    ':is_ouvrable'       => $is_ouvrable,
                    ':is_echange'        => $is_echange,
                    ':is_essayage'       => $is_essayage,
                    ':comment'           => $row[14] ?? '',
                    ':stock_code'        => $ville["reference"] ?? '',
                ]);
            }

        }

        // ✅ CORRECTION PRINCIPALE : JAMAIS SUPPRIMER multi_colis
        // On update ghir statu + totaux
        $statuMulti = ($publish) ? "Validé" : $statut;
        
        $stmtMulti = $pdo->prepare("UPDATE multi_colis SET 
            statu = :statu, 
            n_colis = :nc, 
            produit_prix = :produit_prix,
            vendeur_name = :vendeur_name
            WHERE uniq_id = :id");
        
        $stmtMulti->execute([
            ':statu'         => $statuMulti,
            ':nc'            => $CountColis,
            ':produit_prix'  => $totalProduitPrix,
            ':vendeur_name'  => $nom_store,
            ':id'            => $uniq_id
        ]);

        $pdo->commit();
        
        if ($publish) {
            jsonResponse('redirect', "Les colis ont été modifiés et envoyés avec succès.");
        } else {
            jsonResponse('success', "Les modifications du brouillon ont été sauvegardées avec succès.");
        }

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        jsonResponse('error', valimexSafeError($e));
    }
}

/* ======================== MAIN =========================== */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse('error', "Méthode de requête invalide.");
}

try {
    $exportType   = $_POST['exportType'] ?? '';

    $formData = [
        'OR'           => $_POST['OR'] ?? [],
        'titre'        => $_POST['titre'] ?? [],
        'qty'          => $_POST['qty'] ?? [],
        'prix'         => $_POST['prix'] ?? [],
        'tarif'        => $_POST['tarif'] ?? [], 
        'destinataire' => $_POST['destinataire'] ?? [],
        'phone'        => $_POST['phone'] ?? [],
        'ouvrir'       => $_POST['ouvrir'] ?? [],
        'Echange'      => $_POST['Echange'] ?? [],
        'Fragile'      => $_POST['Fragile'] ?? [],
        'essayage'     => $_POST['essayage'] ?? [],
        'vi_fake'      => $_POST['vi_fake'] ?? [],
        'quartier'     => $_POST['quartier'] ?? [],
        'Adresse'      => $_POST['Adresse'] ?? [],
        'ville_name'   => $_POST['ville_name'] ?? [],
        'Commentaire'  => $_POST['Commentaire'] ?? []
    ];

    $headers = ['Nº', 'produit', 'Qty', 'Prix', 'Frais', 'Destinataire', 'téléphone', 'Ville', 'quartier', 'Adresse', 'Ouvrir', 'Echange', 'Fragile', 'essayage', 'commentaire'];
    
    $fieldMap = [
        'Nº'           => 'OR',
        'produit'      => 'titre',
        'Qty'          => 'qty',
        'Prix'         => 'prix',
        'Frais'        => 'tarif',
        'Destinataire' => 'destinataire',
        'téléphone'    => 'phone',
        'Ville'        => 'vi_fake',
        'quartier'     => 'quartier',
        'Adresse'      => 'Adresse',
        'Ouvrir'       => 'ouvrir',
        'Echange'      => 'Echange',
        'Fragile'      => 'Fragile',
        'essayage'     => 'essayage',
        'commentaire'  => 'Commentaire'
    ];

    $data = [$headers];
    $rowCount = count($formData['OR']);

    for ($i = 0; $i < $rowCount; $i++) {
        $row = [];
        foreach ($headers as $key) {
            $fieldKey = $fieldMap[$key];
            $row[] = $formData[$fieldKey][$i] ?? '';
        }
        $data[] = $row;
    }

    $CountColis = $rowCount;

    switch ($exportType) {
        case 'Sauvegarder':
            Sauvegarder(
                $data,
                "En Modification",
                $pdo,
                $CountColis
            );
            break;

        case 'Exporter En Attente':
            Sauvegarder(
                $data,
                "En Attente",
                $pdo,
                $CountColis
            );
            break;

        default:
            jsonResponse('error', "Type d'action invalide ou non reconnu.");
    }
} catch (Throwable $e) {
    jsonResponse('error', valimexSafeError($e));
}
