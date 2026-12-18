# VALIMEX database on XAMPP

The default application database is `valimex` on MariaDB 10.4.32. Apache serves `C:\xampp\htdocs` on port 80. The landing page has no database dependency. The public price grid, seller, admin and courier modules, PDF scripts and invoice job all load the PDO connection through `Config/application.php` and `Config/Database.php`.

See [Parcel statuses and tracking](PARCEL_STATUS.md) for the status catalog, workflow, legacy mapping and parcel-status migrations.
See [Seller portal and local demo fixtures](SELLER_PORTAL.md) for the dashboard, theme, seeder and cleanup command.
See [the current ForceLog delivery catalog](FORCELOG_DELIVERY_CATALOG.md) for zone membership, tariff and reference reports, and the local setup commands.

## Install or update

Start MySQL and Apache in the XAMPP Control Panel, then run this in PowerShell.

```powershell
Set-Location C:\xampp\htdocs
& C:\xampp\php\php.exe database/migrate.php
```

The runner records a checksum for each migration, rejects an unrelated populated schema, and skips applied versions on repeat. Use `--database=valimex_test_name` for a separate local test database. Configure `VALIMEX_DB_HOST`, `VALIMEX_DB_PORT`, `VALIMEX_DB_USER` and `VALIMEX_DB_PASSWORD` in the invoking environment if using custom MariaDB credentials. Apache can use the same variables via `SetEnv` in its local site configuration. `VALIMEX_BASE_URL` defaults to `http://localhost/`.

### Production Admin routing

The Admin subdomain serves the contents of the project's `Admin` directory at its web root. The production sign-in URL is `https://admin.valimeex.com/Connecter`. Local XAMPP serves the full project and uses `http://localhost/Admin/Connecter`.

Set the following PHP environment values on the Admin host. Make the same `VALIMEX_ADMIN_URL` value available to the public landing page and the vendor account-view flow.

```apache
SetEnv VALIMEX_ADMIN_URL https://admin.valimeex.com/
SetEnv VALIMEX_BASE_URL https://valimeex.com/
```

`VALIMEX_ADMIN_URL` controls Admin links and redirects. Its default on the VALIMEX production domain is the Admin subdomain. `VALIMEX_BASE_URL` identifies the public website and is used for the public assets on the Admin sign-in and reset pages. Keep the existing production database environment variables available to PHP.

On the hosting side, map `admin.valimeex.com` to the deployed project’s `Admin` directory, with its `.htaccess` rewrite rules enabled and its shared sibling directories available to PHP. The host must serve its certificate for `admin.valimeex.com` and redirect HTTP to HTTPS. After deployment, an unauthenticated request to `/dashboard` on the Admin host should redirect to `https://admin.valimeex.com/Connecter`.

### Admin vendor account view

Migrations `022_vendor_account_views.sql` and `023_vendor_impersonation.sql` add the short-lived handoff, session records and actor attribution. Admin and vendor portals must use the same VALIMEX database for the handoff and audit. Configure the vendor base URL once per environment. Local XAMPP defaults to `http://localhost/Vendeur/`. A separate production vendor host uses the following setting on both portals.

```apache
SetEnv VALIMEX_VENDOR_URL https://vendeur.valimeex.com/
```

Set `VALIMEX_ADMIN_URL` on both portals to the HTTPS Admin base URL. The portal URLs determine which origin can submit the handoff and where the return button goes. A table-scoped runtime account needs `SELECT`, `INSERT`, and `UPDATE` on `vendor_account_views` in addition to the existing account, permission and audit grants.

Hostinger’s Git deployment publishes the PHP files. Apply the database migrations separately to the database assigned to both portals. Before enabling the vendor action, confirm `vendor_account_views` has `operating` and `return_channel`, `messages` has `impersonated_by_admin_id`, and the three actor-attribution triggers from migration 023 are installed. Handoff failures write a support reference, stage, SQLSTATE and driver code to the PHP error log when logging is enabled.

Unrestricted Admins have access by default. Assign `vendors.impersonate` explicitly to managed Admins who need vendor-side action access. The old grant only allows listing vendors. The dashboard opens in a separate tab for up to ten minutes with the selected vendor’s existing permissions and ownership checks. Each browser can operate one impersonation session at a time. The single-use POST handoff expires after one minute. Open, action requests and explicit close are recorded in `account_admin_events`. Parcel events, legacy parcel history and support messages retain the acting Admin’s attribution. Returning from the vendor dashboard revokes its separate session. Admin logout also revokes the sessions it opened.

### Parcel archives

Apply pending migrations through `026_portal_parcel_archive.sql` before deploying the portal files. Migration 026 builds on `025_seller_parcel_archives.sql`, retains existing seller archive intervals, and activates the shared archive flags for their parcels. It also creates the active parcel views and the independent permanent-deletion audit.

A table-scoped web account needs `SELECT` on `active_expeditions` and `active_legacy_parcels`, `SELECT` and `INSERT` on `parcel_permanent_deletions`, `INSERT` and `DELETE` on `parcel_events` in addition to its existing read grant, and `DELETE` on `seller_parcel_archives` alongside its existing read and write grants. The database trigger permits tracking deletions only within the audited Admin purge path.

Managed sellers need `parcels.read` and `parcels.archive` to archive. Managed Admins need `parcels.archive.read` to open **Archive Colis**, and separate grants `parcels.restore` and `parcels.purge` for those actions. The Admin archive button on active lists requires `parcels.read` and `parcels.archive`.

### Seller parcel entry series

Run `php database/migrate.php` with migration credentials through `027_seller_parcel_series.sql` before switching the application files. The web account needs `SELECT`, `INSERT`, `UPDATE` on `seller_parcel_series` and `SELECT`, `INSERT`, `DELETE` on `seller_parcel_series_items`. Preserve the existing grants for parcel creation, stock, history, labels and the active parcel view.

Both actions in `Nouvelle_Colis` add confirmed orders to one open series per seller. Closing a series clears its memberships and advances its generation. The parcel data stays in `expeditions`. The A4 generator reads the current seller’s confirmed tracking codes. The pickup page builds its own eligible list. Use `Nouvelle_Colis?lang=ar` for Arabic entry.

## Admin account and background jobs

To bootstrap an administrator, set `VALIMEX_ADMIN_PASSWORD` in the PowerShell process environment, run the following with your own account details, then clear the variable.

```powershell
& C:\xampp\php\php.exe database/create-admin.php --email=admin@example.invalid --username=valimex-admin --name="VALIMEX Admin" --phone=0600000000
Remove-Item Env:VALIMEX_ADMIN_PASSWORD
```

Configure the scheduled invoice job with the PHP CLI. Its default database is also `valimex`.

```powershell
& C:\xampp\php\php.exe C:\xampp\htdocs\Cdn\Cron\Facture_Colis.php
```

## Connection rollback

The legacy database is still available as `vitliv`. Back up any new VALIMEX data before a rollback. For legacy application operation, restore the pre-cutover PHP build from your workspace backup and use its original XAMPP database settings. The old connection values were `localhost:3306`, user `root`, with the local empty password default. When using the shared configuration, this Apache setting switches the connection explicitly.

```apache
SetEnv VALIMEX_DB_NAME vitliv
```

Restart Apache through the XAMPP Control Panel and sign in again. To switch the connection back, remove the override and restart Apache. The migrated code for parcel entry, payouts, imports, courier reset and stock receipt needs the VALIMEX schema. Switching the connection alone cannot roll back those code changes or transfer records between databases.

## Schema and data

| Workflow | Tables and rules |
| --- | --- |
| Admin, seller and courier accounts | `users`, `vendeurs` and `livreurs` retain distinct account flows. Sessions include the role and database identity. |
| Pricing and coverage | `zones`, `villes`, `hubs`, `tarifs_livreurs` and `general` hold coverage, rates and invoice settings. The seed contains one active zone and nine city rates. |
| Parcels and tracking | `expeditions` serves current shipment lists, details and labels. `colis` supports older paths. `historique` stores tracking events. Tracking codes are unique in each parcel table. |
| Handover and return documents | `ramassage`, `bon_distribution`, `bons_reception`, `bon_reception_colis`, `bon`, `bon_sous_livreur`, `bons_verification` and the seller and courier return tables preserve the existing document tables and status values. |
| Finance | `payment`, `bons_paiement_livreur` and `factures` retain settlement and document records. Parcel COD and applied fees use decimals. Seller payout links have their own foreign key. |
| Stock, imports and support | `stock` serves deposit and replenishment requests. `expedition_stock_items` records the actual products and quantities deducted from stock for each saved parcel. The schema also retains `multi_colis`, `tickets`, `messages` and `emails`. |

Parcel entry confirms the applicable rates at save time. Positive `vendeurs.frais_livraison_defaut` values override delivery fees. Zero in that existing seller setting uses the standard tariff. A zero in the city rate grid is a valid fee. The origin comes from the seller’s pickup city. When the profile has no applicable origin, the other-zone rate applies. Existing pickup records and bulk import parcels continue to use their original rate assignment path.

New stock deposits enter the seller’s existing pickup flow. Once a courier marks stock collected, an administrator confirms receipt from the pickup detail. Only then does stock become available for parcel entry. Replenishments merge into the original stock item once receipt is confirmed. Parcel creation locks and deducts inventory in the same transaction as shipment and item inserts.

The seed carries no accounts, credentials, parcels, payments or hubs. The legacy hubs referenced missing city IDs 442 and 456. Confirm VALIMEX hub locations, assignments, coverage outside the seeded Casablanca zone, and the external mail settings before using them operationally. The unused `Admin/operations/Get/Entreprise.php` exporter references an `entreprise` table absent from the source schema. Confirm that feature and its source before enabling it.

## Query plans and local measurements

```powershell
& C:\xampp\php\php.exe database/migrate.php --database=valimex_test_benchmark
& C:\xampp\php\php.exe database/benchmark.php
```

The local run used 100,000 synthetic shipments and 200,000 tracking events. The benchmark warms each query once and reports the median of seven runs. Removing one target index for each comparison leaves all other indexes in place.

| Query | Selected index | Installed median | Median ignoring the target index |
| --- | --- | ---: | ---: |
| Seller parcel list | `idx_expeditions_seller_list` | 0.57 ms | 53.13 ms |
| Seller delivered list | `idx_expeditions_seller_status` | 0.59 ms | 1.53 ms |
| Pending payout sum | `idx_expeditions_seller_payout` | 116.44 ms | 133.19 ms |
| Courier delivery queue | `idx_expeditions_courier_status` | 0.60 ms | 8.99 ms |
| Tracking code lookup | `idx_tracking_code` | 0.25 ms | |
| Tracking history lookup | `idx_code` | 0.35 ms | |

The list and courier indexes support equality filters followed by operation date and ID ordering. The dashboard uses seller and date-range filtering. Separate indexes cover pickup and dispatch references, payouts, returns, invoice due dates and stock pickup references.

## Files changed for parcel entry

| Area | Files |
| --- | --- |
| Seller form and assets | `Vendeur/Nouvelle_Colis.php`, `Cdn/assets/css/parcel-entry.css`, `Cdn/assets/js/Nouvelle_Colis.js` |
| Rates, inventory and save | `Vendeur/includes/Parcel_Pricing.php`, `Vendeur/operations/Get/Parcel_Options.php`, `Vendeur/operations/Add/Colis.php` |
| Parcel details, city edits and fee snapshots | `Vendeur/Detail_Commande.php`, `Vendeur/operations/Modifier/Colis.php`, `Vendeur/operations/Add/Ramassage_Colis.php` |
| Stock deposit and pickup | `Vendeur/Nouveau_Stock.php`, `Vendeur/operations/Add/Stock.php`, `Vendeur/operations/Add/Ramassage_Stock.php`, `Vendeur/includes/Menu.php`, `Vendeur/includes/Workspace.php`, `Livreur/Ramassage_Stock.php`, `Livreur/operations/Modifier/Ramassage_Statut.php` |
| Admin receipt and parcel stock usage | `Admin/Voir_Ramassage.php`, `Admin/operations/Edit/Reception_Stock.php`, `Admin/operations/Add/Colis.php` |
| Non-destructive migrations | `database/migrations/007_seller_parcel_entry.sql`, `database/migrations/008_stock_deposit_replenishments.sql` |

## Files changed for the database cutover

| Area | Files |
| --- | --- |
| Connection and role sessions | `Config/Database.php`, `Config/application.php`, `Config/config.php`, `Config/Auth.php`, `Config/.htaccess`, role and CDN `Config/config.php` wrappers, role `operations/Connecter.php` and `operations/verify.php` handlers, courier `operations/Add/verify.php` and `operations/Modifier/verify.php`, `Tarifs.php` |
| Migration and local setup | `database/.htaccess`, `database/migrate.php`, migrations `001` through `008`, `database/create-admin.php`, `database/benchmark.php`, this guide |
| Parcel queries and seller operations | `Vendeur/dashboard.php`, `Vendeur/operations/Get/Colis.php`, `Vendeur/operations/Get/Total_Colis.php`, `Vendeur/operations/Modifier/Statu_Retour.php`, `Vendeur/operations/Inscription.php`, `Vendeur/Importer_Colis.php`, `Vendeur/operations/Add/import_Data.php`, seller `operations/Add/Multi_Colis.php` and `operations/Modifier/Multi_Colis.php` |
| Payments and courier operations | `Vendeur/operations/Add/Demande_Paiement.php`, `Admin/operations/Edit/payer_Bon_Paiement.php`, `Livreur/operations/Modifier/Colis_Statut.php`, `Livreur/operations/Modifier/Retirer_Colis_Bon_Retour_Livreur.php`, `Livreur/operations/Reset_Password.php` |
| Documents and invoicing | `Cdn/PDF/Label_Parcels.php`, `Cdn/PDF/Etiquette_A4.php`, `Cdn/PDF/Etiquette_10cm.php`, `Cdn/PDF/Etiquette_Carre.php`, `Cdn/PDF/Bons_Livraison.php`, `Livreur/Ajouter_Bons_Livraison.php`, `Cdn/Cron/Facture_Colis.php` |

