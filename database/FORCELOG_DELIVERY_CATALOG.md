# ForceLog delivery catalog

The local XAMPP catalog was built from the supplied zone HTML and the complete ForceLog tariff table. The tariff snapshot matched all 387 source rows when checked on 13 December 2026. [ForceLog tariff table](https://forcelog.ma/tarifs-colis/)

## City-based delivery pricing

The supplied replacement tariff list matches all 387 rows in `forcelog-tariffs.tsv`. Apply `024_city_tariff_availability.sql` through the migration runner, then execute [the catalog import](import-city-zone-and-other-tariffs.sql) in the same database. For a fresh catalog, run the original tariff and delivery-membership imports before this catalog import. Git deployment publishes the application files separately from the database changes.

The catalog import fills a missing operational assignment when a city has exactly one active, source-backed delivery membership and no conflicting hub assignment. Existing operational assignments retain their current zone. This includes Had Soualem and Sidi Rahal, whose source delivery memberships indicate El Jadida. The import updates the zone summaries from the saved operational assignments.

The import applies the supplied amount to **Autre ville** for 359 matched cities. It retains the configured **Même ville** amount and the existing return, refusal and delivery-estimate data. The two delivery tariffs can be configured independently. A confirmed zero is valid. The quote and save compare the resolved pickup and delivery city IDs. The saved operational and delivery zones serve routing. The catalog import only edits cities and zone summaries.

| Active XAMPP catalog after import | Cities |
| --- | ---: |
| Operational zone assigned | 640 |
| Assignments filled by this import | 630 |
| Operational zone still missing | 23 |
| Configured Même ville tariffs | 360 |
| Exact Autre ville tariffs imported | 359 |
| Configured Autre ville tariffs including the local rate | 360 |
| Missing tariffs per case | 290 |
| Tariffs under review per case | 13 |

Twenty-two cities lack an active delivery membership and an operational assignment. Ain Dorij has active memberships in Tetouan and Ouazzane and needs an operational assignment. The [Admin review list](city-zone-tariff-review.tsv) identifies each unresolved city by ID and reference and gives the status of each tariff. Thirteen source rows are held because of conflicting rates or ambiguous localities. See the reference decisions below for the reason by locality.

The import can be rerun. Existing explicit Admin tariff edits are retained. Regenerate the SQL with `php database/build-city-tariff-import.php` after reviewing any source changes.

## Baseline delivery catalog

| Item | Result |
| --- | ---: |
| Zone rows processed | 46 |
| Populated source zones | 36 |
| Named empty zones retained as inactive | 1 |
| Generic or unnamed empty rows omitted | 9 |
| Zone-member rows processed | 658 |
| Distinct zone-city relationships | 641 |
| Distinct source-zone localities | 640 |
| Existing city IDs retained | 357 |
| Localities added | 306 |
| Total city references | 663 |
| Source-zone localities with a configured tariff | 338 |
| Source-zone localities with a missing tariff | 290 |
| Source-zone localities whose tariff needs review | 12 |
| Active ForceLog tariffs across the entire catalog | 359 |
| Existing VALIMEX-only tariffs retained | 1 |

Casablanca contains all 142 distinct locality memberships supplied for that zone, including Bouskoura and Errahma. Casablanca and its individual neighborhoods remain separate priceable destinations. A neighborhood without its own tariff stays unavailable for parcel pricing. Ain Dorij belongs to both Tetouan and Ouazzane.

MARRAKECH-ENVIRONS was retained as an inactive empty zone. Zone - 1 through Zone - 8 and the unnamed row at source ID 26 were omitted. Had Soualem and Sidi Rahal retain their existing Casablanca operational assignment and use El Jadida as their source delivery zone. Source memberships also cover places which currently have no assigned operational hub.

## Reference and tariff decisions

City codes use three uppercase Latin letters from the city name. The importer transliterates names, prefers initials or recognizable consonants, and tries other combinations when a candidate is already taken. The ten examples supplied in the request were reserved first. All 663 references are unique. The database enforces the length, case, and uniqueness. Admin entry points validate that the code uses letters from the name. An existing valid reference stays stable when the seed is rerun.

The membership report identifies all 17 repeated zone-city rows, including Jerada, Bouarfa, the Ajdir (Taza) repeats, and the Casablanca spellings of Errahma and Sidi Bernoussi. Original source spellings are searchable aliases. Ajdir in Al Hoceima and Ajdir in Taza retain distinct records. Four previously held tariff rows now match explicit zone entries for El Cap, Ait Karmas, Alnifa, and Café Maure. Five spelling variants are linked to the pre-existing tariff catalog, including Dar Ould Zidouh, which appears as Dar Oulad Zidoune in the tariff table. [Haut-Commissariat au Plan locality listing](https://www.hcp.ma/file/242342/#page=71)

| Source rows | Locality | Decision |
| --- | --- | --- |
| 31, 223 | Agdz | Published tariffs conflict |
| 35, 311 | Zoumi | Published tariffs conflict and the zone entry is qualified |
| 36, 294 | Oulad Berhili | Published tariffs conflict and do not distinguish the Agadir and Taroudant entries |
| 253 | Marina | Casablanca and Marina Smir are both plausible named destinations |
| 274 | Merzoqa | Confirm whether it refers to the qualified Taza entry |
| 280, 376 | Azghar | Both entries lack a qualifier |
| 282, 374 | Talla and Tala | No reliable match to the supplied locality |
| 313 | Houara | The tariff has no qualifier and the zones list three qualified destinations |

The three qualified Houara localities and the previously imported unqualified Houara remain readable. The unqualified tariff is on hold. Naima versus Naima Région, Marija versus Mrija, and the separately listed initials BYF and KBM merit further review. Separate source labels were retained where the match was uncertain. The reference report lists every location without a listed source-zone membership. Twenty-three catalog records have none, including Sbit, which retains its existing Casablanca operational assignment.

## Run the import

Apply the usual migrations, then run the tariff importer followed by the zone importer. On an existing installation that already has the tariff catalog, rerunning both scripts is safe. The zone importer records membership and aliases transactionally, then enforces the city reference constraints after the first backfill. Seeded rates are preserved when an administrator edits them.

```powershell
& C:\xampp\php\php.exe database/migrate.php
& C:\xampp\php\php.exe database/import-forcelog.php
& C:\xampp\php\php.exe database/import-forcelog-zones.php --report=database
```

The temporary test schemas used the same sequence with `--database=valimex_test_<name>`. If the web database account has table-specific privileges, grant read access to the new table alongside the existing alias grant.

```sql
GRANT SELECT ON valimex.delivery_zone_cities TO 'valimex_runtime'@'localhost';
```

Admins manage delivery charges, return charges, and estimates in [Liste des villes](http://localhost/Admin/Liste_Villes). A confirmed zero is a valid amount. A missing or unresolved tariff excludes automatic pricing while keeping the locality searchable. Bulk imports can keep unresolved destinations as drafts. Pickup rechecks the current database tariff for parcels without a confirmed fee snapshot. Existing snapshots retain their prices.

## Source files and reports

- [Zone-source snapshot](forcelog-zones.json), [tariff-source snapshot](forcelog-tariffs.tsv), and [explicit matching decisions](forcelog-zone-decisions.php).
- [Zone report](forcelog-zone-report.tsv) covers every source zone, including empty rows.
- [Membership report](forcelog-memberships-report.tsv) covers every source locality label, its city ID and reference, membership decision, tariff state, and matching notes.
- [Reference report](forcelog-references-report.tsv) contains all 663 city codes, delivery and operational zones, and tariff states.
- [Initial tariff review](forcelog-review.tsv) retains each row number, published rate, and original decision. The current membership report records the four rows resolved using the zone data.

## Local checks

- Compared all 387 current tariff rows with the snapshot and checked the stored numeric values for 375 linked rows. This includes the held, unqualified Houara row with its original values preserved.
- Verified all 658 membership rows against the database and all 663 references against the three-letter rule. MariaDB rejected lowercase and duplicate references in a test transaction.
- Ran the imports on a fresh isolated schema and reran the seeds against both isolated and live databases. The repeat zone seed added zero records. The live checksums for parcels, hubs, tracking events, and reception bons matched their pre-import values.
- Opened the live public tariff page in Chrome. Tested zone filtering, reference and alias searches, a confirmed zero return fee, an unavailable tariff, seller pricing overrides, Admin and seller parcel creation, CSV import, and pricing during pickup against isolated XAMPP data.
- Tested Admin city and zone lookup, tariff editing, preservation of edits on a repeat seed, reception bon creation, and a parcel scan in the isolated portal.

## Application wiring

- `database/migrations/020_delivery_zone_catalog.sql`, `database/migrations/021_delivery_zone_source_names.sql`, `database/import-forcelog-zones.php`, and `database/import-forcelog.php` manage catalog fields, references, memberships, and initial tariffs.
- `Config/City_Reference.php`, `Config/Locations.php`, and `Config/Parcel_Receipt.php` provide shared validation, search, pricing, and destination resolution.
- `Admin/Ajouter_Ville.php`, `Admin/Liste_Villes.php`, `Admin/Liste_Zones.php`, and `Admin/operations/{Add/Villes,Edit/Ville}.php` expose the catalog and maintain tariffs and references.
- `Admin/{Ajouter_Colis,Modifier_Colis,Liste_Colis,Liste_Colis2}.php`, `Admin/includes/{Parcel_List_Filters,Workspace_Head}.php`, and `Admin/operations/{Add/Colis,Edit/Colis,Get/fetch_colis}.php` use delivery memberships in entry and filters.
- `Vendeur/{Nouvelle_Colis,Modifier_Colis,List_Colis,Nouvelle_Ramassage_Colis}.php`, `Vendeur/includes/Workspace_Head.php`, and `Vendeur/operations/{Add/Colis,Add/Ramassage_Colis,Get/Parcel_Options,Modifier/Colis,Modifier/Relancer_Colis}.php` use the shared catalog and pricing data.
- `Vendeur/{Multi_Colis,Modifier_Multi_Colis}.php`, `Admin/Modifier_Multi_Colis.php`, `Vendeur/operations/{Add/Multi_Colis,Add/import_Data,Modifier/Multi_Colis}.php`, and the Admin bulk handlers `Edit/Multi_Colis.php` and `Add/import_*.php` use catalog matches and keep the draft workflow.
- `Tarifs.php` and `Cdn/assets/js/{city-catalog,Nouvelle_Colis,Liste_Colis_Req}.js` use the shared search and pricing fields.
