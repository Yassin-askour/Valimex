<?php

function valimexCourierManifestEntry(PDO $pdo, int $courier, string $reference, string $tracking, bool $add): array
{
    if ($tracking === '' || $reference === '' || str_contains($tracking, ',')) {
        throw new DomainException('Référence de bon ou de colis invalide.');
    }
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare("SELECT id, bon_livraison_colis_list FROM bon_sous_livreur
            WHERE bon_livraison = ? AND responsable_id = ? AND bon_livraison_statu = 'Brouillon' FOR UPDATE");
        $find->execute([$reference, $courier]);
        $bon = $find->fetch(PDO::FETCH_ASSOC);
        if (!$bon) {
            throw new DomainException('Bon brouillon introuvable.');
        }
        $list = array_values(array_filter(array_map('trim', explode(',', (string) $bon['bon_livraison_colis_list'])), 'strlen'));
        $index = array_search($tracking, $list, true);
        if ($add && $index !== false) {
            $pdo->rollBack();
            return ['warning' => 'Ce colis figure déjà dans ce bon.'];
        }
        if (!$add && $index === false) {
            throw new DomainException('Ce colis ne figure pas dans ce bon.');
        }
        if ($add) {
            $change = $pdo->prepare("UPDATE colis SET bon_livraison_sous_livreur = ?
                WHERE colis_id = ? AND livreur_id = ? AND sous_livreur_id = 0 AND bon_livraison_sous_livreur IS NULL");
            $change->execute([$reference, $tracking, $courier]);
            $list[] = $tracking;
        } else {
            $change = $pdo->prepare('UPDATE colis SET bon_livraison_sous_livreur = NULL
                WHERE colis_id = ? AND livreur_id = ? AND bon_livraison_sous_livreur = ?');
            $change->execute([$tracking, $courier, $reference]);
            unset($list[$index]);
        }
        if ($change->rowCount() !== 1) {
            throw new DomainException('Ce colis n’est pas disponible pour votre compte.');
        }
        $pdo->prepare('UPDATE bon_sous_livreur SET bon_livraison_colis_list = ?, num_colis = ? WHERE id = ? AND responsable_id = ?')
            ->execute([$list ? implode(', ', $list) . ', ' : '', count($list), $bon['id'], $courier]);
        $pdo->commit();
        return ['success' => true, 'colis' => ['colis_id' => $tracking]];
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

