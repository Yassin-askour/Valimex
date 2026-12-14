# VALIMEX hub, city, and zone audit

## Hub creation

Apache rewrites `/Admin/Hubs` to `Admin/Hubs.php`. The form filters cities in the browser and posts to `/Admin/operations/Edit/traitement_hub`, which runs under the existing admin session and same-origin checks.

An authenticated Chrome submission using the isolated XAMPP database returned HTTP 500 and inserted no hub. The Apache error was MariaDB 1054, SQLSTATE 42S22. The handler selected `zones.nom` and the schema defines `zones.name`. The legacy insert also omitted `hubs.ville`, which has no default. A rolled-back replay of that insert in the local SQL mode produced MariaDB warning 1364. The old edit path could change the city ID without updating its label.

The repaired form and handler use the same city and zone IDs, take labels from the catalog, and keep the admin guard, same-origin check, and a purpose-specific CSRF token. A city can have several hubs. The handler rejects a repeated hub name within the same city, using the catalog's case-insensitive collation. It locks the city during the duplicate check and write. A hub with parcel, courier, document, or event references cannot change its city or zone. Deactivation uses the existing blocked status and keeps every reference.

## Catalog and workflow findings

| Area | Observed relationship and result |
| --- | --- |
| Live data | There were nine active cities in one active zone, zero hubs, 33 expeditions, and 178 parcel events. The checked live records had no duplicate city names within a zone, duplicate zone names, inconsistent zone city counts or ID lists, orphaned catalog references, inconsistent parcel city/zone pairs, or orphaned event hub IDs. Existing destination city/zone IDs were present on all 33 expeditions. |
| Schema | `villes.zones_id` gives a city one current zone. The schema and selectors support many cities in a zone and several hubs in one city or zone. Migration 015 adds the city-to-zone relationship and validates each hub's pair against the city's current zone. It also adds hub lookup indexes for the city/name and zone/city paths. |
| City and zone maintenance | Catalog changes preserve referenced rows. City moves are rejected when the city already appears as a hub location or recorded parcel or pickup location. City names used by name-based seller profiles are protected from a rename. Zone changes update the current city catalog labels. Archived cities and inactive zones remain available to historical lookups by ID. |
| Parcel entry, pickup, and pricing | Individual admin parcel forms send the city ID and read the zone and names from the catalog. An unrelated parcel edit preserves the recorded location. Seller parcel entry resolves the destination by ID, and the pickup form now posts an ID. Pickup checks the city and keeps the parcel's confirmed tariff. A name-only import preserves an unresolved draft when several city records match. Bulk publishing rejects ambiguous matches. |
| Receipt and distribution | A receipt references a hub by ID. Receipt and distribution creation check for an active hub. Couriers see their assigned hub, and distribution creation validates that the selected courier and hub share the same zone. Existing receipt processing uses the hub's zone and the parcel's saved destination zone. Distribution requires a parcel received in the destination zone through the existing workflow. |
| Returns and settlements | Existing courier returns and payment documents can be created for eligible parcels from a deactivated hub. The selected courier must belong to that hub and zone. Existing documents and tracking events retain their IDs and recorded labels. |
| Reports | The admin parcel city, zone and hub filters use IDs for current records. Name-based fallback for older parcels requires an unambiguous city match. The zone ranking groups current parcels by zone ID and keeps the saved label as a fallback for older data. |

## Local verification

- Submitted the actual Hub add and edit modals under XAMPP using Chrome. Verified the list display, city filtering, saved IDs and labels, duplicate rejection, invalid input, a mismatched city and zone, a missing CSRF token, and an unauthenticated request.
- Created two hubs in the same city. Moved an unused hub to another city and zone. Created a receipt for that hub and verified that relocation was then refused. Deactivated it, checked that the receipt still referenced the original hub, verified that the receipt selector and handler excluded it for new work, then reactivated it.
- Exercised city and zone creation, duplicate city rejection, a blocked city move, zone rename and city rollups, city archival, and zone deactivation. Verified courier creation and assignment, rejection for the wrong hub and zone, valid and invalid dispatches, seller pickup by city ID with the confirmed fee preserved, and the admin parcel-city filter.
- Ran receipt scan and confirmation, dispatch and parcel status regression checks. Verified admin parcel creation and editing against canonical city and zone data. Verified return and payment rejection for a mismatched hub and creation for eligible existing parcels after hub deactivation.
- MariaDB rejected an inconsistent hub city/zone pair under the new foreign key. Migration 015 was applied to the isolated schema and to `valimex`. Extended checksums matched before and after for 17 live business tables. Test transactions and records used `valimex_test_install`. The main URL returned the expected sign-in redirect without an admin session.
- Imported a synthetic seller CSV with a unique city and a city name shared by two zones. Verified that the unique city saved the correct IDs and the ambiguous draft preserved the city label with both IDs unset. Verified rejection of the ambiguous name in the seller bulk form.
- PHP lint covered all modified PHP files. Successful workflow tests used the isolated XAMPP listener at port 8094 and the same PHP project files as port 80.

## Remaining review

- No separate sorting or inter-hub transfer screen was exercised. The checked app paths use receipt and distribution. Confirm operational closure procedures before disabling a hub that still has parcels waiting for a new dispatch.
- External carrier imports still supply city names. A name that matches several cities leaves the draft's city and zone IDs blank for review. Carrier-specific sample files were unavailable for end-to-end verification. The existing seller profile and some older documents also store display names, so historical name-only rows require review if catalog names become ambiguous.
- Courier payment batch creation still decides eligibility using the seller payment link while writing to a courier payment link. The location checks were verified. Confirm the settlement rule before changing which parcels a repeated payout batch can include.

## Changed files


- `database/HUB_LOCATION_AUDIT.md`
- `Admin/Ajouter_Bon_Distribution.php`
- `Admin/Ajouter_Bon_Paiement.php`
- `Admin/Ajouter_Bon_Reception.php`
- `Admin/Ajouter_Bon_Retour.php`
- `Admin/Ajouter_Colis.php`
- `Admin/Ajouter_Livreur.php`
- `Admin/Ajouter_Ville.php`
- `Admin/Ajouter_Zone.php`
- `Admin/dashboard.php`
- `Admin/Hubs.php`
- `Admin/Liste_Colis.php`
- `Admin/Liste_Colis2.php`
- `Admin/Liste_Villes.php`
- `Admin/Liste_Zones.php`
- `Admin/Modifier_Colis.php`
- `Admin/Modifier_Livreur.php`
- `Admin/operations/Add/Bon_Distribution.php`
- `Admin/operations/Add/Bon_Paiement.php`
- `Admin/operations/Add/Bon_Reception.php`
- `Admin/operations/Add/Bon_Retour.php`
- `Admin/operations/Add/Colis.php`
- `Admin/operations/Add/import_Colis_CasaTawsil.php`
- `Admin/operations/Add/import_Colis_Speedelex.php`
- `Admin/operations/Add/import_Colis_VioExpress.php`
- `Admin/operations/Add/import_Data.php`
- `Admin/operations/Add/Livreur.php`
- `Admin/operations/Add/Villes.php`
- `Admin/operations/Add/Zone.php`
- `Admin/operations/Delete/Ville.php`
- `Admin/operations/Delete/Zone.php`
- `Admin/operations/Edit/Changer_Livreur.php`
- `Admin/operations/Edit/Colis.php`
- `Admin/operations/Edit/Livreur.php`
- `Admin/operations/Edit/Livreur_Statut.php`
- `Admin/operations/Edit/Multi_Colis.php`
- `Admin/operations/Edit/traitement_hub.php`
- `Admin/operations/Edit/Ville.php`
- `Admin/operations/Edit/Zone.php`
- `Admin/operations/Get/fetch_colis.php`
- `Admin/operations/Get/get_hubs_by_zone.php`
- `Admin/operations/Get/get_livreurs_by_hub.php`
- `Admin/operations/Status/Ville.php`
- `Admin/operations/Status/Zone.php`
- `Config/Locations.php`
- `database/migrations/015_hub_location_integrity.sql`
- `Livreur/Ajouter_Bon_Distribution.php`
- `Livreur/Ajouter_Bon_Reception.php`
- `Livreur/operations/Add/Bon_Distribution.php`
- `Livreur/operations/Add/Bon_Reception.php`
- `Livreur/operations/Get/get_hubs_by_zone.php`
- `Livreur/operations/Get/get_livreurs_by_hub.php`
- `Vendeur/includes/Parcel_Pricing.php`
- `Vendeur/Nouvelle_Colis.php`
- `Vendeur/Nouvelle_Ramassage_Colis.php`
- `Vendeur/operations/Add/import_Data.php`
- `Vendeur/operations/Add/Multi_Colis.php`
- `Vendeur/operations/Add/Ramassage_Colis.php`
- `Vendeur/operations/Modifier/Multi_Colis.php`
