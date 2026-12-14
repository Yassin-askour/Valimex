# Initial ForceLog tariff import

This records the original tariff-only import. See [the delivery catalog](FORCELOG_DELIVERY_CATALOG.md) for current memberships, city references, and the additional tariff decisions.

The [ForceLog tariff page](https://forcelog.ma/tarifs-colis/) was captured on 13 December 2026. Its `tablepress-5` table contains exactly 387 numbered rows, including the rows after the first client-side page. The [source snapshot](forcelog-tariffs.tsv) preserves each row's location label, delivery and return charges in MAD, and estimate text. The tariff cells take precedence over the surrounding prose.

## Import result

- 356 locations received a tariff. This added 348 city records and matched eight existing city IDs with their operational zone intact. The existing Sbit entry has no source row and retains its rate.
- 371 source rows are represented by those 356 locations. The remaining 16 source rows are represented by 12 review entries. The [row-by-row report](forcelog-review.tsv) contains every decision and lists all 348 imported destinations that lack an operational zone. It is a record of the initial import and can be regenerated to check the current assignments.
- Equivalent repeats were consolidated for Moulay Abdellah, Jerada, Bouarfa, Missour, Assa, Oued Amlil, and Sidi Jaber. The matched spelling pairs include Tit Melil/Tit Mellil, Tleta El Akhsass/Lakhssas, Boukidaren/Boukidan, Sidi Smail/Sidi Ismail, Laayoun Cherqia/Laayoune-Oujda, and the two spellings of Had Oulad Zbaïr and Aïn Beni Mathar. The original labels remain searchable aliases. The two Ajdir entries remain separate, as do the southern Laâyoune and El Aïoun Sidi Mellouk. Mellalyène and Ajdir (Taza) retain their source spellings as well as corrected labels. See the references for the [Lakhsas postal name](https://codepostal.e-tice.com/tleta-el-akhsass/), [Boukidan](https://fr.wikipedia.org/wiki/Boukidan), [Sidi Smail](https://www.hcp.ma/region-drda/attachment/565982/#page=189), [El Aïoun Sidi Mellouk](https://fr.wikipedia.org/wiki/El_A%C3%AFoun_Sidi_Mellouk) and [Oulad Zbaïr](https://www.ziz.ma/?p=585).
- Conflicting rows for Agdz, Zoumi and Oulad Berhili need explicit rate decisions. Azghar, Marina, El Cap, Café Maure, Talla, Tala, Merzoqa, Alnifa and Ait Karmas require location confirmation. The report keeps their row numbers and all published tariff values.

## Installation and operation

Run the usual migration runner to apply 018 and 019. On deployments using a table-scoped web account, grant read access to the alias catalog. The XAMPP runtime grant is:

```sql
GRANT SELECT ON valimex.ville_aliases TO 'valimex_runtime'@'localhost';
```

Run the seeder using the migration account. Use a `valimex_test_*` schema for a test run.

```powershell
& C:\xampp\php\php.exe database/import-forcelog.php --report=database/forcelog-review.tsv
```

The seeder locks the catalog and initializes tariffs in one transaction. It uses a unique source key per resolved destination and refuses ambiguous catalog matches. Replaying the seed retains IDs, zone assignments and administrator tariff edits. The snapshot is versioned in the project and the seeder uses it without a network request.

ForceLog publishes one delivery and one return fee per location. Both existing VALIMEX rate columns receive each amount. A single estimate such as 12 h is stored with equal minimum and maximum values. The separate refusal charge and the seller's delivery override retain the existing VALIMEX rules. New references beginning `FL` are internal tracking identifiers; operational hub, zone and routing code assignment remain separate.

Edit tariffs and review « Non affectée » destinations in `/Admin/Liste_Villes`. An authorized operator can assign an existing zone there. Existing parcel location snapshots stay as saved. A destination can have a tariff and accept a new parcel before it has an operational zone. Zone and hub workflows still require their existing valid network assignments. Existing draft imports and legacy bulk shipments retain their existing pricing-at-pickup workflow.
