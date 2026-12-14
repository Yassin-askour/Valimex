# VALIMEX admin parcel status rollout

## Source of truth

The admin portal uses the same live MariaDB catalog as the seller portal. The catalog comprises `parcel_statuses`, `parcel_status_palette`, `parcel_status_aliases`, and `parcel_transitions`. The shipment columns `expeditions.status_code` and `colis.status_code` provide the normalized current state. The older enum values remain available for the existing database triggers, document workflows, and historical records. No schema or data migration was needed.

| Code | French label |
| --- | --- |
| `draft` | Brouillon |
| `import_edit` | À compléter |
| `created` | Créé |
| `pickup_requested` | Ramassage demandé |
| `pickup_assigned` | À ramasser |
| `picked_up` | Ramassé |
| `at_hub` | En dépôt |
| `out_for_delivery` | En livraison |
| `delivery_issue` | Incident livraison |
| `postponed` | Reporté |
| `delivered` | Livré |
| `refused` | Refusé |
| `cancelled` | Annulé |
| `return_received` | Reçu retour |
| `return_requested` | Retour demandé |
| `return_prepared` | Retour préparé |
| `returned` | Retourné vendeur |
| `returned_to_stock` | Retourné stock |
| `legacy` | Statut hérité |

## Admin behavior

- The dashboard and AJAX shipment reports count normalized statuses. The lists and grouped return filter use the shared catalog. Existing saved or bookmarked legacy filter labels still resolve to their catalog status.
- Shipment detail, timelines, receipt, dispatch and return screens show the normalized status. Notes, contact attempts, dates, depot and document references stay in the timeline. Pickup, invoice, payment, and manifest statuses retain their own meaning.
- The parcel actions menu loads allowed outcomes for the selected parcel. The server checks the admin role, CSRF token, current event version, and the database transition table. The active workflow still controls steps such as depot receipt and assignment to a delivery manifest.
- Shipment updates and their tracking events share the same database transaction. The existing triggers record the actor and time. An identical retry does not add a second status event, and a stale form cannot apply a different status to a later version of the parcel. Courier reassignment uses the shipment’s actual manifest membership and preserves the shipment status.
- Batch publication locks the batch and its rows, checks that the parcels are still in preparation, and records publication using the same trigger. Renewing the request after publication keeps the original parcel and event.
- The established payout and courier documents still generate with their own financial or document status. They contain no parcel-status column to relabel. The admin button labeled “Exporter Les Colis” publishes the existing batch. It does not produce a spreadsheet in the current handler.

## Historical values and boundaries

The catalog deliberately keeps `A Préparé`, `En Voyage`, `Intéressé`, `Reimburse`, and blank or unmapped values under `legacy`. Admin detail and tracking retain the original value and use the catalog’s historical description when available. The audit found no current unmapped shipment rows in the main database. A separate historical fixture verified `En Voyage` remains readable.

Origin and destination receipt both use `at_hub`. The destination depot and receipt document distinguish them. The legacy send-document routes have no operational sorting or transfer flow to exercise. No separate sorting or transit state is in the catalog. Origin and destination receipt were exercised using separate parcels.

The unused `Admin/operations/Get/Facturs.php` endpoint expects shipment columns that the invoice table lacks. Repairing that invoice report requires a defined invoice-to-shipment presentation. The operational payment and PDF routes remain separate from it.

## Verification

Authenticated browser and API checks used the separate XAMPP instance and its isolated test database. The `/Admin/` entry route now opens the guarded dashboard. Signed-out visitors still reach the admin sign-in screen. The tests did not use business records on the main database.

- Verified creation, pickup request, pickup assignment, collection, origin and destination receipt, local dispatch, removal from dispatch, courier reassignment, delivery, incident, rescheduling, refusal, cancellation, and return receipt and completion.
- Verified role checks, CSRF, rejection of an invalid transition, an identical retry, and rejection of a stale update. Checked that the recorded actor was the test administrator and that COD, delivery fees, return fees, refusal fees, and payment status stayed consistent through the status changes.
- Checked list filters for canonical codes, a saved legacy label and the return group. Compared the actual seller and admin badge color and label. Checked the dashboard and AJAX figures against MariaDB, and checked historical detail, timeline notes and PDF generation.
- Exercised single and bulk return receipt, repeat requests, and the legacy intake and dispatch actions. Tested publication of a staged batch, and checked that retrying added no second publication event.
- Sorting, line-haul transit, external status notifications, and a complete warehouse return-to-stock workflow were outside the verified checks. The return-to-stock label still comes from the catalog.

## Changed files

- `Admin/Bon_Distribution.php`
- `Admin/Bon_Retour_Livreur.php`
- `Admin/Bon_Retour_Vendeur.php`
- `Admin/Colis_Info.php`
- `Admin/dashboard.php`
- `Admin/Details_Bon_Livreur.php`
- `Admin/includes/Parcel_Status_Modal.php`
- `Admin/includes/Workspace_Head.php`
- `Admin/index.php`
- `Admin/Liste_Colis.php`
- `Admin/Liste_Colis2.php`
- `Admin/Modifier_Colis.php`
- `Admin/Modifier_Multi_Colis.php`
- `Admin/operations/Add/ajouter_bon_retour_vendeur.php`
- `Admin/operations/Add/Ajouter_Colis_Distribution.php`
- `Admin/operations/Add/Bon_Paiement.php`
- `Admin/operations/Add/Bon_Retour.php`
- `Admin/operations/Add/XBon_Paiement.php`
- `Admin/operations/Delete/Retirer_Colis_Distribution.php`
- `Admin/operations/Edit/Change_Ramasseur.php`
- `Admin/operations/Edit/Changer_Livreur.php`
- `Admin/operations/Edit/Colis.php`
- `Admin/operations/Edit/Colis_Statut.php`
- `Admin/operations/Edit/Colis_To_Livreur.php`
- `Admin/operations/Edit/Enregistrer_Bon_Distribution.php`
- `Admin/operations/Edit/Multi_Colis.php`
- `Admin/operations/Edit/Reception_Colis.php`
- `Admin/operations/Edit/Remove_From_Livreur.php`
- `Admin/operations/Edit/Retour_Colis_Multiple.php`
- `Admin/operations/Edit/Retour_Colis_Scan.php`
- `Admin/operations/Edit/Retour_Colis_Vendeur_Scan.php`
- `Admin/operations/Edit/Send_To_Livreur.php`
- `Admin/operations/Edit/Traiter_Retour.php`
- `Admin/operations/Edit/Traiter_Retour_Multiple.php`
- `Admin/operations/Edit/Valide_Bon_Retour.php`
- `Admin/operations/Edit/Valider_Reception.php`
- `Admin/operations/Get/Chart_Data.php`
- `Admin/operations/Get/Colis_Meme_Zone.php`
- `Admin/operations/Get/fetch_colis.php`
- `Admin/operations/Get/get_colis_stats.php`
- `Admin/operations/Get/Get_Dispo_Colis.php`
- `Admin/operations/Get/get_gift_stats.php`
- `Admin/operations/Get/Historique.php`
- `Admin/operations/Get/Parcel_Status_Actions.php`
- `Admin/operations/Get/Ramasse_Colis.php`
- `Admin/operations/Get/XXColis.php`
- `Admin/operations/verify.php`
- `Admin/Reception.php`
- `Admin/Retoure_Lireur.php`
- `Admin/Verification_Lireur.php`
- `Cdn/assets/css/parcel-status.css`
- `Cdn/assets/css/valimex-seller.css`
- `Cdn/assets/js/admin-parcel-status.js`
- `Cdn/assets/js/loadHistorique.js`
- `Config/Admin_Parcel_Status.php`
- `Config/Parcel_Receipt.php`
- `Config/Parcel_Status.php`
- `Vendeur/includes/Workspace_Head.php`
- `database/ADMIN_PARCEL_STATUS.md`
