# VALIMEX parcel status picker

## Cause

The old dialog queried the live transition table and then applied a separate six-status delivery allowlist in PHP. For an administrator opening Créé, that intersection contained only Annulé. Créé was the current status badge.

The replacement reads the role-specific next transitions, order, phases, definitions, and colors from the existing catalog. It presents direct changes as radio choices, document operations as links, and unmet prerequisites as disabled entries with an explanation. The POST handler uses the same action rules under a parcel lock. Storage values come from the existing aliases and shipment enum, with the established assignment value used for a pickup assignment event.

## Statuses by stage

| Stage | Existing labels shown when applicable |
| --- | --- |
| Préparation | Brouillon, À compléter, Créé |
| Ramassage | Ramassage demandé, À ramasser, Ramassé |
| Dépôt | En dépôt |
| Livraison | En livraison, Incident livraison, Reporté |
| Résultat de la livraison | Livré, Refusé, Annulé |
| Retours | Reçu retour, Retour demandé, Retour préparé, Retourné vendeur, Retourné stock |

Administrators can record pickup creation, assign a courier, and record collection for a parcel marked Créé once the relevant prerequisites are met. A pickup already in progress is managed through its existing document. Hub intake and destination receipt share En dépôt. Distribution and reverse logistics use their existing documents. The main local database had zero active depots and zero active couriers at verification time, so the picker explains those unavailable prerequisites there.

Incident reasons remain tracking details. Sorting, transit, and exchange have no separate current status code in the catalog. Historical values such as A Préparé, En Voyage, Intéressé, and Reimburse retain their existing legacy mappings and original text. Retourné stock remains subject to its actual stock workflow.

The new courier picker retains the established delivery billing rule and discloses it before confirmation. Admin status updates preserve COD, fees, stock, and payment state. Seller actions continue to use their dedicated owner-scoped workflows.

## Verified locally

- Used Chromium against the existing XAMPP test instance and isolated database. The main localhost server served the picker stylesheet and redirected signed-out users to admin sign-in.
- Checked all five catalog targets from Créé, the pickup address and courier fields, pickup assignment and collection, role-scoped options, receipt and dispatch, invalid and document-only POST rejection, and retries without duplicate events.
- Checked admin COD, fee and payment values through a pickup update. Tested incident reason, comment, actor, tracking entry, and dated rescheduling.
- Verified courier proof requirements, invalid MIME rejection, upload and filename feedback for a sample PNG, timeline attachment, and the delivery billing disclosure. Tested seller return actions and denial of admin options to the seller.
- Checked keyboard selection and Escape, one success message, desktop and 390 px viewport layout, and horizontal bounds. All 15 PHP files and the picker JavaScript passed syntax checks.

## Changed files

- Admin UI and action wiring
  - `Admin/includes/Parcel_Status_Modal.php`
  - `Admin/includes/Workspace_Head.php`
  - `Admin/Liste_Bon_Ramassage.php`
  - `Admin/operations/Get/Parcel_Status_Actions.php`
  - `Admin/operations/Edit/Colis_Statut.php`
- Courier UI and action wiring
  - `Livreur/dashboard.php`
  - `Livreur/Liste_Colis.php`
  - `Livreur/operations/Get/Parcel_Status_Actions.php`
  - `Livreur/operations/Modifier/Colis_Statut.php`
- Shared rules and rendering
  - `Config/Parcel_Status_Picker.php`
  - `Config/Parcel_Picker_HTTP.php`
  - `Config/Parcel_Status.php`
  - `Config/Parcel_Actions.php`
  - `Config/Parcel_Receipt.php`
  - `Config/Admin_Parcel_Status.php`
  - `Cdn/assets/js/admin-parcel-status.js`
  - `Cdn/assets/css/parcel-status-picker.css`

The rollout uses the existing schema and tracking triggers. No migration was applied.
