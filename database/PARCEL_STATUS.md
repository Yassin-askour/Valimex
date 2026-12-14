# VALIMEX parcel statuses and tracking

The seller and staff screens use a normalized `status_code` for the current status. Existing `expeditions.statut` and `colis.statu` values remain available to the deployed handlers, financial queries, imports, and bookmarked filters. The status catalog, aliases, palette, and permitted transitions live in MariaDB.

All four migrations are applied to `valimex`. You can repeat the migration runner safely on this XAMPP project.

```powershell
Set-Location C:\xampp\htdocs
& C:\xampp\php\php.exe database/migrate.php
```

| Migration | Work |
| --- | --- |
| `009_parcel_status_catalog.sql` | Adds the catalog, legacy aliases, role transition rules, current codes, indexes, and event journal. Backfills codes without touching historic dates. |
| `010_parcel_status_audit.sql` | Validates authenticated transitions for the current and older parcel tables. Records the event within the same database write and makes the new journal append-only. |
| `011_parcel_receipt_actors.sql` | Records the courier separately from the administrator on reception documents. |
| `012_parcel_recipient_events.sql` | Records actual changes to recipient details while keeping the current shipment status. |
| `017_parcel_reception.sql` | Adds reception snapshots, an exclusive open claim per parcel, an append-only bon history, and a revision guard for undoing a scan. |

For deployments with a table-scoped database account, apply migration 017 first, then grant that account `SELECT` and `INSERT` on `reception_events`. Creation writes the bon and its events in one transaction, and the scanning page reads those events. Keep the audit table append-only. The local XAMPP database uses this grant:

```sql
GRANT SELECT, INSERT ON valimex.reception_events TO 'valimex_runtime'@'localhost';
```

## Status catalog

| Code | French label | Definition | Palette |
| --- | --- | --- | --- |
| `draft` | Brouillon | Saisie du colis en brouillon. | slate |
| `import_edit` | À compléter | Lot importé ou en modification. | slate |
| `created` | Créé | Colis enregistré et en attente de remise. | slate |
| `pickup_requested` | Ramassage demandé | Demande de ramassage enregistrée. | slate |
| `pickup_assigned` | À ramasser | Ramassage affecté ou reprogrammé. | blue |
| `picked_up` | Ramassé | Colis collecté par le livreur. | blue |
| `at_hub` | En dépôt | Colis disponible dans le circuit dépôt ou stock. | blue |
| `out_for_delivery` | En livraison | Colis confié au livreur chargé de la livraison. | orange |
| `delivery_issue` | Incident livraison | La livraison nécessite un suivi. | amber |
| `postponed` | Reporté | La livraison a été reprogrammée. | amber |
| `delivered` | Livré | Colis remis au destinataire. | green |
| `refused` | Refusé | Colis refusé par le destinataire. | red |
| `cancelled` | Annulé | Expédition annulée. | red |
| `return_received` | Reçu retour | Colis retourné au dépôt. | teal |
| `return_requested` | Retour demandé | Le vendeur a demandé la remise de son retour. | rose |
| `return_prepared` | Retour préparé | Colis affecté à un bon de retour vendeur. | teal |
| `returned` | Retourné vendeur | Retour remis au vendeur ou réception confirmée par lui. | dark-green |
| `returned_to_stock` | Retourné stock | Retour en stock enregistré. | teal |
| `legacy` | Statut hérité | Valeur historique à vérifier. | slate |

## Deployed workflow

| Flow | Status and event behavior | Current role |
| --- | --- | --- |
| Creation | Manual entry starts at `created`. A draft is `draft`. CSV and Excel entries stay at `import_edit` until published. Entry from available stock starts at `at_hub` with a distinct stock-creation event. | Seller or admin |
| Pickup request and assignment | `created` → `pickup_requested` → `pickup_assigned`. A request can go straight to assignment when the seller already has a pickup courier. Cancelling the pickup returns the parcel to `created`. Rescheduling a pickup retains the pickup phase. | Seller requests, admin assigns, assigned courier records collection outcome |
| Collection | `pickup_requested` or `pickup_assigned` → `picked_up`. The event records the pickup reference and actor. | Assigned courier or admin |
| Hub scan and confirmation | Scanning attaches the parcel and records receipt immediately. `Reçu Ville` applies when the destination city ID equals the hub city ID. `Reçu Hub` covers other cities. Both use the main code `at_hub`. An open bon can restore a scan to its exact previous status while its receipt revision still matches. Closure confirms the manifest. | Admin or courier at the assigned hub |
| Local distribution | A parcel received in its destination city becomes eligible for distribution once its bon is closed. The record keeps the dispatch reference and courier as it moves to `out_for_delivery`. | Admin or courier within the existing assignment scope |
| Delivery | `out_for_delivery`, `delivery_issue`, and `postponed` form the active delivery phase. Real attempt outcomes stay in the event description. It can finish as `delivered`, `refused`, or `cancelled`. An authorized admin can also cancel before dispatch. | Assigned courier or admin |
| Return intake | Refused or cancelled parcels can be assigned to a courier return document. Attachment to a document is an event. Scanning the physical return changes the parcel to `return_received`. | Existing courier return workflow or admin |
| Seller handover | Admin preparation moves `return_received` → `return_prepared`. Admin handover scanning moves it to `returned`. The seller’s separate existing route supports `return_received` → `return_requested` → `returned` when the seller confirms receipt. | Admin or owning seller, depending on route |
| Redelivery | The owning seller can request another delivery after the depot receives a return. Recipient edits are recorded separately when they leave the current status unchanged. | Owning seller or admin in the existing edit workflow |

The transition table in migration 009 records the server-side edges, including the existing document reversals and redispatch paths. The application keeps the administrative and courier role guards and checks parcel ownership or the relevant pickup or hub assignment. Confirming a delivery through the courier flow retains the existing invoicing event. Payment requests, payment settlement, stock deductions, and applied fees use their existing fields.

The intercity dispatch screens `Admin/Ajouter_Bon_Envoie.php` and `Admin/Liste_Bon_Envoie.php` currently have no operational form or handler. Standalone sorting, intercity travel, and exchange replacement are therefore absent from the new active status list. The exchange flag stays available on a parcel. The existing return preparation code does not prove the parcel is ready for counter pickup, so it uses **Retour préparé**. No automatic return-to-stock inventory action is inferred from the historical stock label.

## Legacy values

| Operational value or synonym | Main code | Event meaning |
| --- | --- | --- |
| `Brouillon` | `draft` | Saisie du colis en brouillon. |
| `En Modification` | `import_edit` | Colis à compléter. |
| `En Attente` | `created` | Colis enregistré. |
| `En Attente Ramassage` | `pickup_requested` | Le vendeur a demandé un ramassage. |
| `Ramassage En Cour` | `pickup_assigned` | Le ramassage a été attribué à un livreur. |
| `Ramassage Reporté` | `pickup_assigned` | Le ramassage a été reprogrammé. |
| `Ramassage Annulé` | `created` | La demande de ramassage a été annulée. |
| `Ramassé` | `picked_up` | Colis collecté. |
| `Entrepote` | `at_hub` | Colis enregistré en entrepôt. |
| `Entrepôt` | `at_hub` | Colis enregistré en entrepôt. |
| `Reçu Hub` | `at_hub` | Réception enregistrée au dépôt. |
| `Reçu Ville` | `at_hub` | Réception enregistrée dans la zone de livraison. |
| `En Cours de Livraison` | `out_for_delivery` | Colis confié au livreur pour livraison. |
| `En Cours Livraison` | `out_for_delivery` | Colis confié au livreur pour livraison. |
| `Injoiniable` | `delivery_issue` | Le destinataire était injoignable. |
| `Injoignable` | `delivery_issue` | Le destinataire était injoignable. |
| `Pas De Répons 1` | `delivery_issue` | Première tentative de contact sans réponse. |
| `Pas De Répons 2` | `delivery_issue` | Deuxième tentative de contact sans réponse. |
| `Boîte vocale` | `delivery_issue` | La tentative de contact a abouti à la messagerie vocale. |
| `Traitement Suivi` | `delivery_issue` | Suivi de la livraison en cours. |
| `Relancer` | `delivery_issue` | Une nouvelle tentative est prévue. |
| `Relancer Vers Un Nouveau Client` | `delivery_issue` | Le vendeur a demandé une nouvelle livraison. |
| `Reporté` | `postponed` | Livraison reportée. |
| `Programmé` | `postponed` | Une date de livraison a été programmée. |
| `Livré` | `delivered` | Colis remis au destinataire. |
| `Refusé` | `refused` | Colis refusé. |
| `Annulé` | `cancelled` | Expédition annulée. |
| `Retour Entrepot` | `return_received` | Le colis est revenu au dépôt. |
| `Demande Retour` | `return_requested` | Le vendeur a demandé la remise du retour. |
| `Preparation Retour Pour Client` | `return_prepared` | Un bon de retour vendeur a été préparé. |
| `Retourné` | `returned` | Retour vendeur enregistré. |
| `Retourné En Stock` | `returned_to_stock` | Retour en stock enregistré. |
| `A Préparé` | `legacy` | Préparation mentionnée dans le suivi historique. |
| `En Voyage` | `legacy` | Transfert mentionné dans le suivi historique. |
| `Reimburse` | `legacy` | Mention financière historique. |
| `Intéressé` | `legacy` | Mention de suivi historique. |
| Empty enum value | `legacy` | Valeur historique non renseignée. |

**Review values** are `A Préparé`, `En Voyage`, `Reimburse`, `Intéressé`, empty values, and unrecognized variants. Their original text and timestamps are preserved. At verification there were zero such rows in the current `valimex` parcel tables and three existing parcel history records were retained. The mapping also accepts unaccented spellings and the existing `Retour_Tout` saved filter. Every existing raw status remains stored as before.

## Colors and timeline visibility

| Palette | Badge background | Badge text | Chart color |
| --- | --- | --- | --- |
| slate | `#edf1f6` | `#33465e` | `#4b6179` |
| blue | `#e7f1ff` | `#1a4c92` | `#2163ab` |
| indigo | `#eeedff` | `#463584` | `#5e46a4` |
| orange | `#ffefdf` | `#86410e` | `#a7480e` |
| amber | `#fff3cc` | `#73420a` | `#8b5718` |
| green | `#e6f6eb` | `#1a5a37` | `#247347` |
| red | `#fde9e9` | `#8a2934` | `#ae3f46` |
| teal | `#dff6f1` | `#164f4d` | `#217970` |
| rose | `#fce7f1` | `#812450` | `#a33465` |
| dark-green | `#d6eee0` | `#164832` | `#1a6644` |

List badges, delivery and return document screens, seller and staff timelines, and dashboard status charts get their colors from this catalog. The measured badge text contrast for the palette ranges from 6.72 to 8.65 against its paired background. The financial badges are displayed separately.

The seller timeline shows safe event descriptions, dates, and the depot city or recorded locality when available. Staff views retain actor IDs, operational references, private notes, and historical proofs. Older rows remain in `historique` and are read alongside the new event journal. The seller view suppresses a nearby legacy row when it represents the same status transition and uses a generic description for ambiguous historical entries. The public landing page still has no parcel lookup feed. The project has no parcel-status notification delivery workflow to change.

## Browser and database verification

- An isolated XAMPP listener served the same application against `valimex_test_install`.
- The local flow covered creation, a real recipient edit, pickup request, courier assignment, collection, hub scan and confirmation, local distribution, a failed contact attempt with a private note, rescheduling, and delivery.
- A second parcel was refused, scanned into the depot return, placed on a seller return document, and scanned at handover.
- Verified that forbidden actions did not change state, retries did not add a second status event, and the seller could not read another seller’s history or staff notes.
- Verified the normalized seller and staff lists, an existing bookmarked status filter, dashboard counts, an earlier parcel history, and an authorized PDF label.
- Ran the invoice job and seller payout against test parcels. Payment changed independently of the main status, fee, and tracking event count. Tested CSV import into **À compléter** and the XLS export.
- The PDF label format carries parcel and recipient fields. The existing XLS export carries spreadsheet order fields. Document statuses and payment statuses keep their existing meaning.

## Application files changed

- `database/PARCEL_STATUS.md`
- `database/README.md`

- `Admin/Bon_Distribution.php`
- `Admin/Bon_Retour_Livreur.php`
- `Admin/Colis_Info.php`
- `Admin/dashboard.php`
- `Admin/Details_Bon_Livreur.php`
- `Admin/Liste_Colis.php`
- `Admin/Liste_Colis2.php`
- `Admin/Modifier_Colis.php`
- `Admin/operations/Add/Ajouter_Colis_Distribution.php`
- `Admin/operations/Add/Bon_Retour.php`
- `Admin/operations/Add/Scan_Colis.php`
- `Admin/operations/Edit/Change_Ramasseur.php`
- `Admin/operations/Edit/Colis_Statut.php`
- `Admin/operations/Edit/Enregistrer.php`
- `Admin/operations/Edit/Ramassage_Statut.php`
- `Admin/operations/Edit/Retour_Colis_Scan.php`
- `Admin/operations/Get/fetch_colis.php`
- `Admin/operations/Get/get_bons_reception.php`
- `Admin/operations/Get/Get_Dispo_Colis.php`
- `Admin/operations/Get/Get_Scanned_Colis.php`
- `Admin/operations/Get/Historique.php`
- `Admin/operations/verify.php`
- `Admin/Reception.php`
- `Admin/Retoure_Lireur.php`
- `Admin/Verification_Lireur.php`
- `Cdn/assets/ajax/Analyse_Statuts_Finaux.js`
- `Cdn/assets/ajax/Colis_Statistiques.js`
- `Cdn/assets/ajax/Statistiques_Expeditions.js`
- `Cdn/assets/ajax/Statistiques_Generales.js`
- `Cdn/assets/js/loadHistorique.js`
- `Config/application.php`
- `Config/Parcel_Actions.php`
- `Config/Parcel_Receipt.php`
- `Config/Parcel_Status.php`
- `database/migrate.php`
- `database/migrations/009_parcel_status_catalog.sql`
- `database/migrations/010_parcel_status_audit.sql`
- `database/migrations/011_parcel_receipt_actors.sql`
- `database/migrations/012_parcel_recipient_events.sql`
- `Livreur/Bon_Distribution.php`
- `Livreur/dashboard.php`
- `Livreur/Detail_Commande.php`
- `Livreur/Details_Bon_Retour_Livreur.php`
- `Livreur/Liste_Colis.php`
- `Livreur/operations/Add/Ajouter_Colis_Distribution.php`
- `Livreur/operations/Add/Bon_Reception.php`
- `Livreur/operations/Add/Scan_Colis.php`
- `Livreur/operations/Add/verify.php`
- `Livreur/operations/Get/get_bons_reception.php`
- `Livreur/operations/Get/Get_Dispo_Colis.php`
- `Livreur/operations/Get/Get_Scanned_Colis.php`
- `Livreur/operations/Get/Historique.php`
- `Livreur/operations/Modifier/Colis_Statut.php`
- `Livreur/operations/Modifier/Enregistrer.php`
- `Livreur/operations/Modifier/Ramassage_Statut.php`
- `Livreur/operations/Modifier/verify.php`
- `Livreur/operations/verify.php`
- `Livreur/Reception.php`
- `Livreur/Retoure_Lireur.php`
- `Livreur/Verification_Lireur.php`
- `Vendeur/Colis_Livres_Facture.php`
- `Vendeur/Colis_Livres_Non_Facture.php`
- `Vendeur/dashboard.php`
- `Vendeur/Detail_Commande.php`
- `Vendeur/includes/Menu.php`
- `Vendeur/includes/Workspace.php`
- `Vendeur/List_Colis.php`
- `Vendeur/operations/Get/Chart_Data.php`
- `Vendeur/operations/Get/Chart_Data2.php`
- `Vendeur/operations/Get/Colis.php`
- `Vendeur/operations/Get/Historique.php`
- `Vendeur/operations/Get/Statistiques_Expeditions.php`
- `Vendeur/operations/Get/Total_Colis.php`
- `Vendeur/operations/Modifier/Coli_Enregistree.php`
- `Vendeur/operations/verify.php`
