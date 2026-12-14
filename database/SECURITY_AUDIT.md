# VALIMEX security and database audit

Audited 6 December 2026 on the existing XAMPP application at http://localhost/. The running stack was Apache 2.4.58, PHP 8.2.12, and MariaDB 10.4.32. The application uses the `valimex` schema. Browser tests that wrote data used a separate local Apache instance, the existing isolated `valimex_test_install` schema, synthetic accounts, and a local SMTP capture service.

## Database assessment

The live schema now has 38 InnoDB tables and 14 applied migrations. Before migration 014, the database had 14 foreign keys, 18 unique keys excluding primary keys, and 13 parcel-status triggers. The base schema, reference seeds, and incremental migrations support the current parcel, stock, pickup, tracking, payment, support, and account flows. Active city records existed. No operational depot was configured in the main database, so an administrator must configure a depot before approving a new courier there.

The schema stores current shipment and payment totals in fixed-precision decimal columns. Phone numbers are text. Normalized status codes coexist with legacy French statuses. Parcel events have a composite timeline index and database triggers. The seller list and dashboard queries selected owner and status indexes in the local EXPLAIN checks. The small local dataset limits conclusions about query plans at production scale.

Aggregate checks found no orphan stock, payment, pickup, and support owner links in the relationships inspected. The sampled shipment, city and courier relationships, tracked status codes, journal links, and parcel quantity and price checks also passed. Password-format checks found compatible hashes in the existing accounts inspected. The live schema contained seller accounts at audit time, so the courier and administrator password flows were exercised with newly created QA accounts. Checksums matched before and after migration on `vendeurs`, `livreurs`, `users`, `expeditions`, `colis`, `parcel_events`, `historique`, `stock`, `payment`, `ramassage`, `tickets`, and `messages`.

## High severity

| Finding and affected code or data | Change and verification |
| --- | --- |
| Unauthenticated financial and return PDF downloads, and directly served identity, banking, contract, support and payout documents. Affected `Cdn/PDF/Bon_Paiement*.php`, `Bon_Retour.php`, `Bon_Verification.php`, `CdnStorage` and `Admin/Storage`. | Applied role and document ownership checks in `Config/Pdf_Access.php` and `Cdn/Private_Document.php`. Apache protects the physical storage paths and blocks script handling in upload folders. In isolated Chromium, signed-out, wrong-role and other-seller requests were denied. The owner and administrator could retrieve the appropriate documents. |
| Password recovery codes lacked enforced expiry and were stored in plaintext. Affected seller and courier recovery handlers and legacy reset columns. | Added role-scoped SHA-256 digests for random 256-bit codes, 30-minute expiry, transactional single use, CSRF, per-IP and per-account limits, and generic feedback. New links carry the code in a URL fragment, then submit it over POST and clear it from the browser address. The browser suite completed both reset flows, checked password confirmation, and verified expiry, digest length, single use and old-session invalidation using the seller fixture. Mail was sent only to the local capture service. |
| Courier self-registration could create a usable account with a default depot. Legacy staff-auth handler files and a retired courier integration were still directly reachable. | New couriers remain inactive until staff assign a valid depot and approve the account. Public forms cannot choose the role. Staff accounts are provisioned through the existing CLI. Retired handlers return 404. The isolated suite tested courier registration, acceptance of terms, denied premature approval, and sign-in after depot assignment and staff approval. |
| Browser input was concatenated into SQL sort direction, pagination, and date-column clauses. Affected the admin seller list, admin pickup list, and the admin and courier reception lists. The admin seller details response also exposed credentials-related columns. | These list handlers now select SQL identifiers or directions from fixed values and constrain page sizes. Seller details return only fields used by the admin UI. The authenticated checks used normal and unrecognized sort labels and confirmed the seller details response excluded credential fields. Legacy authenticated templates also had raw seller-controlled HTML sinks. The seller support flow and specified admin parcel list fields now escape that output. |
| A courier could access a reception record outside their depot. Several courier and seller write handlers accepted IDs without applying role ownership to the mutation. | The courier reception listing, detail, confirmation, and removal check the current courier’s depot. Courier manifests and unassignment require the appropriate courier ownership. Seller relaunch and comments require the parcel’s seller. Isolated tests covered reception scope, unauthorized stock/support access, and the document routes. Other individual legacy mutations were reviewed and linted. |
| The web application used the local database administrator with global privileges. | The normal Apache application now uses a dedicated account with table-level grants on the 38 VALIMEX tables, zero global privileges, zero grantable privileges, and zero grants on other schemas. The migration CLI uses its own administrative settings. Credentials are in an ACL-restricted local file outside htdocs. The connection identity, a prepared transaction followed by rollback, and public routes on port 80 were verified. |
| SMTP and integration credentials were embedded in legacy PHP. Prior credentials and old access logs are outside the scope of source edits. | The active email flows now read external configuration. The obsolete courier integration was retired. The targeted source re-scan found no literals matching the identified settings. **Open.** Rotate the former credentials at their providers and review whether legacy access logs or archived source contain historical credentials or reset URLs. The workspace has no Git metadata for reviewing prior commits. |

## Medium severity

| Finding and affected code or data | Change and verification |
| --- | --- |
| Login lacked rate limits and session rotation. Old settings did not enforce strict session mode or appropriate cookie flags. GET logout could end sessions. | The role entry points share prepared identity lookups and PHP password verification, reject ambiguous matches, rate-limit attempts, and regenerate the session ID. Cookies are HttpOnly and SameSite=Lax. Secure is enabled for HTTPS and stays off in local HTTP. Logout requires POST and CSRF and clears the session. Password changes recheck the current password and invalidate other sessions. Chromium exercised all three login roles, rate limiting, both user password-change forms, and logout. |
| Legacy state changes could be requested via a link, and forms had uneven CSRF coverage. Affected admin seller settlement, seller administration, reception confirmation, distribution reversal, and authentication forms. | Scoped token-protected POST to those write paths. Existing authenticated legacy POST paths also check the same origin. Verified admin settlement updates its linked shipment in one transaction, rejects GET and tokenless POST, and keeps the original payment timestamp when repeated. Verified a same-depot courier can scan and confirm a receipt. GET, tokenless POST, and cross-depot confirmation did not change receipt state. **Open.** The admin distribution reversal form and handler passed syntax and anonymous access checks. Some legacy actions still rely on the shared same-origin POST check. The courier return and distribution lists reference missing endpoints. Confirm the intended courier permissions and workflow before restoring those actions. |
| Some upload handlers accepted files by extension or stored them under executable web paths. Seller support could show user-entered markup. Raw PHP errors exposed internal details. | Added size and content checks, generated filenames where practical, blocked execution in upload directories, escaped support output, restricted sensitive downloads, and standardized database-error responses. The browser tested a text file claiming to be an image, support output, and restricted document delivery. The admin parcel edit also locks the shipment and distribution document and rolls back on failure. That legacy edit was syntax-checked. **Open.** Review legacy imports and public media storage end to end, and decide how existing personally identifiable uploads should be retained and scanned. |
| Application logic protects several relationships that have no foreign key. Legacy `colis` and `expeditions` coexist. Older manifests contain lists of IDs in text fields. Some parent identifiers can be zero or null. | The audit compared the schema, constraints, code, migrations, and populated relationships. Stock parcel lines, shipment idempotency, and append-only events were checked in the isolated database. **Open.** Review the ownership of `expeditions.vendeur_id`, `stock.vendeur_id`, `payment.vendeur_id`, and legacy documents, then agree how stale IDs and sentinel values should be reconciled before adding constraints or replacing text manifests. |
| Email uniqueness exists, while the database does not enforce global uniqueness for every phone, courier CIN, or staff username. Financial fields are fixed precision on current flows, with integer fees still present in legacy city or subcourier columns. | Added supporting indexes, kept email and parcel key constraints, rejected ambiguous sign-in, and serialized courier duplicate checks in the public and staff create/edit paths. **Open.** Decide which normalized identifiers must be globally unique, how to resolve historic collisions, and whether legacy tariffs need fractional values before a stricter migration. |
| MariaDB’s system table `mysql.db` reported Aria index corruption and rejected a schema-wide grant. | A read-only `CHECK TABLE` confirmed corruption. `mysql.tables_priv` passed its check. Table-level grants allowed the local app to run without changing shared system tables. **Open.** Repair or restore `mysql.db` during a backed-up maintenance window, then revalidate all affected schema grants. Review runtime grants when migrations add application tables. |
| Seller activation and account recovery depend on outgoing mail. No public admin recovery workflow exists. Synchronous email can still produce a response-time difference for a known account. | Tested activation, resend and both recovery flows using an isolated mail capture. Admin enrollment stays CLI-only. The stale subordinate invite required a retired endpoint and was disabled. **Open.** Supply deployment SMTP settings, choose an admin recovery procedure and a supported subcourier onboarding policy if needed, and consider a paced mail queue for uniform timing. Old issued links need to be requested again. |

## Low severity and completeness

| Finding and affected code or data | Change and verification |
| --- | --- |
| The old enterprise export references the missing `entreprise` table. | Added a guarded unavailable response to the export. Recreating the table requires the intended fields, source records, and ownership. |
| Some legacy pages combine old status fields with compatibility layers, and logging, dependency upgrades, external integrations, and query behavior under production load were outside the local QA setup. | Reviewed the actual local configuration, migrations, and representative request paths. Deployment needs its own version maintenance, HTTPS and SMTP verification, and end-to-end checks for live integrations. |

## Migration and verification

- Applied `database/migrations/014_auth_security.sql` in the isolated schema and in the configured `valimex` schema. It adds two authentication metadata tables and four supporting indexes. A second run reported the migration already applied. No business records were inserted, updated, deleted, or migrated in `valimex` during this audit.
- On port 80, the homepage, tariffs, all three sign-in pages, and both public registration and forgotten-password pages responded. Signed-out dashboards redirected to sign-in. Direct private files, a protected PDF, the database directory, and vendored PHP were denied. Public CSS still loaded. Local cookie flags were inspected without exposing their values.
- Isolated Chromium ran registration and activation, courier approval, all three sign-ins, session rotation, both recovery flows, password changes, throttling, and POST logout. It also covered export and attachment ownership, stock ownership and exhaustion, repeated parcel submissions, append-only event recording, support output, upload content validation, and seller payout settlement.
- All 167 edited PHP files passed syntax checks. The shared authentication JavaScript and Apache configuration passed their syntax checks. MariaDB also refused direct changes and deletion of existing journal entries in the isolated schema. Production TLS, production email, active carrier integrations, and every legacy workflow were outside the verified checks. The changes use the existing PHP hashing APIs. [PHP session configuration](https://www.php.net/manual/en/session.security.ini.php) [OWASP password recovery guidance](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html) [OWASP file upload guidance](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html)

## Changed files

175 project files. The local database connection settings outside the document root are at `C:/xampp/valimex-runtime/database.json`. Migration 014 and the MariaDB runtime account are the only persistent database configuration changes in the main instance.

- `.htaccess`
- `Admin/.htaccess`
- `Admin/dashboard.php`
- `Admin/Liste_Bon_Distribution.php`
- `Admin/Liste_Bon_Paiement_Pour_Vendeur.php`
- `Admin/Modifier_Colis.php`
- `Admin/operations/Add/ajouter_bon_retour_vendeur.php`
- `Admin/operations/Add/Ajouter_Colis_Distribution.php`
- `Admin/operations/Add/bon.php`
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
- `Admin/operations/Add/XBon_Paiement.php`
- `Admin/operations/Add/Zone.php`
- `Admin/operations/Connecter.php`
- `Admin/operations/Delete/Bon.php`
- `Admin/operations/Delete/Remove_Colis.php`
- `Admin/operations/Delete/Retirer_Colis_Bon_Livreur.php`
- `Admin/operations/Delete/Retirer_Colis_Bon_Paiement_Livreur.php`
- `Admin/operations/Delete/Retirer_Colis_Distribution.php`
- `Admin/operations/Delete/Ville.php`
- `Admin/operations/Delete/Zone.php`
- `Admin/operations/Edit/Colis.php`
- `Admin/operations/Edit/Colis_To_Livreur.php`
- `Admin/operations/Edit/Devalider_Bon_Distribution.php`
- `Admin/operations/Edit/Enregistrer.php`
- `Admin/operations/Edit/Enregistrer_Bon_Distribution.php`
- `Admin/operations/Edit/Livreur.php`
- `Admin/operations/Edit/Livreur_Statut.php`
- `Admin/operations/Edit/Multi_Colis.php`
- `Admin/operations/Edit/Password.php`
- `Admin/operations/Edit/payer_Bon_Paiement.php`
- `Admin/operations/Edit/Payer_Bons_Paiement_Livreurs.php`
- `Admin/operations/Edit/Remove_From_Livreur.php`
- `Admin/operations/Edit/Retour_Colis_Multiple.php`
- `Admin/operations/Edit/Retour_Colis_Scan.php`
- `Admin/operations/Edit/Retour_Colis_Vendeur_Scan.php`
- `Admin/operations/Edit/Traiter_Retour.php`
- `Admin/operations/Edit/Traiter_Retour_Multiple.php`
- `Admin/operations/Edit/Update_Colis_Bon_Paiement_Livreur.php`
- `Admin/operations/Edit/Update_Frais_Bon_Livreur.php`
- `Admin/operations/Edit/Update_Vendeur.php`
- `Admin/operations/Edit/User_Statut.php`
- `Admin/operations/Edit/Valid_Bon_retour.php`
- `Admin/operations/Edit/Valid_Bon_Verification.php`
- `Admin/operations/Edit/Valide_Bon_Retour.php`
- `Admin/operations/Edit/Valider_Reception.php`
- `Admin/operations/Edit/Ville.php`
- `Admin/operations/Edit/XVilles.php`
- `Admin/operations/Edit/XXValid_bon_payment.php`
- `Admin/operations/Edit/Zone.php`
- `Admin/operations/Forgot_Password.php`
- `Admin/operations/Get/bon_affectation_colis.php`
- `Admin/operations/Get/Chart_Data.php`
- `Admin/operations/Get/Entreprise.php`
- `Admin/operations/Get/Facturs.php`
- `Admin/operations/Get/fetch_colis.php`
- `Admin/operations/Get/get_bons_ramassage.php`
- `Admin/operations/Get/get_bons_reception.php`
- `Admin/operations/Get/Get_Dispo_Colis.php`
- `Admin/operations/Get/get_gift_stats.php`
- `Admin/operations/Get/Get_Scanned_Colis.php`
- `Admin/operations/Get/Livreur_Colis.php`
- `Admin/operations/Get/vendeurs.php`
- `Admin/operations/Get/XXColis.php`
- `Admin/operations/Inscription.php`
- `Admin/operations/logout.php`
- `Admin/operations/Resend_Email.php`
- `Admin/operations/Reset_Password.php`
- `Admin/operations/Status/Ville.php`
- `Admin/operations/Status/Zone.php`
- `Admin/operations/verify.php`
- `Admin/Reception.php`
- `Admin/Storage/.htaccess`
- `Admin/Vendeurs.php`
- `Admin/Villes.php`
- `Cdn/.htaccess`
- `Cdn/PDF/Bon_Paiement.php`
- `Cdn/PDF/Bon_Paiement_V.php`
- `Cdn/PDF/Bon_Retour.php`
- `Cdn/PDF/Bon_Verification.php`
- `Cdn/Private_Document.php`
- `CdnStorage/.htaccess`
- `Config/application.php`
- `Config/Auth.php`
- `Config/Courier_Manifest.php`
- `Config/Database.php`
- `Config/Parcel_Receipt.php`
- `Config/Pdf_Access.php`
- `Config/Public_Account_Recovery.php`
- `Config/Public_Auth.php`
- `Config/Public_Mail.php`
- `Config/Upload_Security.php`
- `database/migrations/014_auth_security.sql`
- `database/SECURITY_AUDIT.md`
- `Landing_Assets/js/valimex-auth.js`
- `Landing_Assets/valimex-auth.php`
- `Livreur/Detail_Commande.php`
- `Livreur/Inscription.php`
- `Livreur/operations/Add/Ajouter_Colis_Distribution.php`
- `Livreur/operations/Add/bon.php`
- `Livreur/operations/Add/Bon_Distribution.php`
- `Livreur/operations/Add/Bon_Reception.php`
- `Livreur/operations/Add/Equipe.php`
- `Livreur/operations/Add/verify.php`
- `Livreur/operations/Connecter.php`
- `Livreur/operations/Delete/Bon_Livraison.php`
- `Livreur/operations/Delete/Livreur.php`
- `Livreur/operations/Delete/Remove_Colis.php`
- `Livreur/operations/Delete/Retirer_Colis_Distribution.php`
- `Livreur/operations/Get/bon_affectation_colis.php`
- `Livreur/operations/Get/Chart_Data.php`
- `Livreur/operations/Get/get_bons_reception.php`
- `Livreur/operations/Get/Get_Dispo_Colis.php`
- `Livreur/operations/Get/get_gift_stats.php`
- `Livreur/operations/Get/Get_Scanned_Colis.php`
- `Livreur/operations/Inscription.php`
- `Livreur/operations/logout.php`
- `Livreur/operations/Modifier/Colis_To_Livreur.php`
- `Livreur/operations/Modifier/Desaffecter_Colis.php`
- `Livreur/operations/Modifier/Desaffecter_Colis_Multiple.php`
- `Livreur/operations/Modifier/Enregistrer.php`
- `Livreur/operations/Modifier/Enregistrer_Bon_Distribution.php`
- `Livreur/operations/Modifier/Password.php`
- `Livreur/operations/Modifier/Remove_From_Livreur.php`
- `Livreur/operations/Modifier/Retirer_Colis_Bon_Retour_Livreur.php`
- `Livreur/operations/Modifier/Scan_Colis_Bon_Retour_Livreur.php`
- `Livreur/operations/Modifier/Scan_Colis_Bon_Retour_Livreur_Bulk.php`
- `Livreur/operations/Modifier/Traiter_Retour.php`
- `Livreur/operations/Modifier/Traiter_Retour_Multiple.php`
- `Livreur/operations/Modifier/Update_Frait_Livruer.php`
- `Livreur/operations/Modifier/Valid_bon_livraison.php`
- `Livreur/operations/Modifier/Valid_bon_payment.php`
- `Livreur/operations/Modifier/verify.php`
- `Livreur/operations/Reset_Password.php`
- `Livreur/operations/verify.php`
- `Livreur/Parametre_Security.php`
- `Livreur/Reception.php`
- `Livreur/Reset_Password.php`
- `Livreur/x.php`
- `Vendeur/200.php`
- `Vendeur/Inscription.php`
- `Vendeur/operations/Add/AddMessage.php`
- `Vendeur/operations/Add/AddMessageFile.php`
- `Vendeur/operations/Add/Colis_Commentaire.php`
- `Vendeur/operations/Add/CreerTicket.php`
- `Vendeur/operations/Add/import_Data.php`
- `Vendeur/operations/Add/Multi_Colis.php`
- `Vendeur/operations/Connecter.php`
- `Vendeur/operations/Get/Colis.php`
- `Vendeur/operations/Get/Demandes.php`
- `Vendeur/operations/Get/GetMessages.php`
- `Vendeur/operations/Get/Statistiques_Expeditions.php`
- `Vendeur/operations/Inscription.php`
- `Vendeur/operations/logout.php`
- `Vendeur/operations/Modifier/Multi_Colis.php`
- `Vendeur/operations/Modifier/Parametre_Account.php`
- `Vendeur/operations/Modifier/Parametre_Paiement.php`
- `Vendeur/operations/Modifier/Parametre_Security.php`
- `Vendeur/operations/Modifier/Relancer_Colis.php`
- `Vendeur/operations/Resend_Email.php`
- `Vendeur/operations/Reset_Password.php`
- `Vendeur/operations/verify.php`
- `Vendeur/operations/Verify_Account.php`
- `Vendeur/Parametre_Security.php`
- `Vendeur/Reset_Password.php`
- `Vendeur/Support.php`
