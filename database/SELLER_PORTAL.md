# Espace vendeur VALIMEX

The authenticated entry point is [localhost/Vendeur/](http://localhost/Vendeur/). Apache rewrites extensionless URLs using Vendeur/.htaccess. Vendeur/dashboard.php serves [the dashboard](http://localhost/Vendeur/dashboard) through the existing seller session guard and Config/Database.php. The local XAMPP site uses the valimex MariaDB database.

The period selector applies to parcels created during the selected interval. Drafts and uncompleted imports are outside that cohort. Status cards use the current state of those parcels. The activity chart shows recorded creation and delivery dates in the selected interval, and the “Prochain ramassage” card uses the seller’s upcoming pickup schedule. The navbar search reuses the seller parcel list. The bell links to support and counts unread support replies for that seller. Light and dark preferences use the template’s existing browser settings mechanism with a seller-specific key.

## Demo fixtures

Run from C:\xampp\htdocs. Set the process environment variable VALIMEX_DEMO_PASSWORD to a new password of at least 12 bytes before creating the demo seller for the first time.

~~~powershell
& C:\xampp\php\php.exe database/migrate.php
& C:\xampp\php\php.exe database/demo-parcels.php --local-development
~~~

Sign in as demo-vendeur@example.invalid to see the 30 sample parcels. The records belong to Atelier Démo. Their tracking codes run from DEMO-VLX-001 through DEMO-VLX-030. The fixture updates through supported states and uses the usual tracking triggers. It uses active city tariffs, records pickup and delivery milestones, and preserves the actual COD and billing rules. Demo parcels are excluded from the seller’s available payout balance and payout requests. Their document and courier assignments are left empty, so previewing the dashboard does not require creating operational documents or test staff accounts.

Migration 013_seller_demo_fixtures.sql adds the fixture registry and a nullable relationship for fixture-generated tracking events. Normal tracking events remain append-only. The demo script checks the local XAMPP environment and restricts the schema to valimex or valimex_test_*. Set VALIMEX_DB_NAME explicitly to run against an isolated development copy.

To remove the demo parcels and the tracking events created by the seeder, run the cleanup command. It keeps the demo login available for reuse and stops if a fixture parcel has acquired non-fixture activity or operational links.

~~~powershell
& C:\xampp\php\php.exe database/demo-parcels.php --local-development --cleanup
~~~

## Changed project files

| Area | Files |
| --- | --- |
| Dashboard and data | Vendeur/dashboard.php, Vendeur/includes/Dashboard_Data.php, Cdn/assets/css/valimex-dashboard.css, Cdn/assets/js/valimex-dashboard.js |
| Shared seller shell | Vendeur/index.php, Vendeur/includes/Workspace.php, Vendeur/includes/Workspace_Head.php, Vendeur/includes/Menu.php, Vendeur/includes/Navbar.php, Vendeur/includes/Support_Notifications.php, Cdn/assets/css/valimex-seller.css, Cdn/assets/js/valimex-seller.js, Cdn/assets/js/config.js, Cdn/assets/img/valimex-seller-brand.png |
| Seller modules | Vendeur/List_Colis.php, Vendeur/operations/Get/Colis.php, Vendeur/Detail_Commande.php, Vendeur/includes/Payment_Status.php, Vendeur/Nouvelle_Colis.php, Cdn/assets/css/parcel-entry.css, Vendeur/Support.php, Vendeur/Demande_Paiement.php, Vendeur/operations/Add/Demande_Paiement.php |
| Tracking colors and fixtures | Config/Parcel_Status.php, database/migrations/013_seller_demo_fixtures.sql, database/demo-parcels.php, database/README.md, database/SELLER_PORTAL.md |

The shared shell and theme cover the dashboard, parcel creation and editing, lists and tracking details, pickups, stock, payments and COD, returns, Excel import and lots, documentation, support, account, payment settings, and account security.

## Local verification

Chrome opened the regular port-80 XAMPP dashboard and seller routes in both themes. The 30-day dashboard showed 30 parcels and 13 deliveries. The seven-day filter showed seven parcels and two deliveries. The active navigation, icon rail, tooltips, mobile drawer, parcel search, city tariff picker, parcel details and tracking dialog worked in the browser. Desktop, tablet and narrow mobile checks included 1586, 820 and 320 pixel viewports.

The isolated XAMPP instance also verified seller isolation, unread support replies, the pickup widget and detail page, Excel lot detail and edit screens, the XLS template, the dashboard’s empty and chart fallback states, and exclusion of demo parcels from payout claims. The fixture cleanup removed 30 parcels and their fixture events. Rerunning the seeder against the local development database added zero duplicates. Its 30 parcels contain 178 events, and the three existing parcels were preserved.
