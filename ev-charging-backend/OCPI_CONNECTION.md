# OCPI connection milestone

QR scanning follow-up (13 November 2026): the member-only POST `/api/mobile/charging/resolve-code` resolves local charger numbers and custom `FYP-OCPI:country:party:location[:evse:connector]` demo labels. It reads the catalog without contacting scanned URLs or starting sessions. Only simulated CPO locations are supported by the custom format. See `C:/EV_Charger/docs/ocpi-qr-scanning.md` and the generated labels in `C:/EV_Charger/output/ocpi-qr-labels/index.html` for phone testing. This is an application simulation feature, not a universal OCPI QR specification.

The agreed FYP scope, confirmed on 12 November 2026, uses **simulated OCPI providers** because the collaborating company is still preparing its OCPI capability. Project acceptance uses the local simulators for partner connections, roaming authorization, charging sessions, tariffs, CDRs, and simulated payment confirmation. The report should describe this implementation and its simulation assumptions.

Laravel represents `MY-FYP`. Fictional CPO `MY-SIM` supplies charging locations, tariffs, command results, sessions, and final CDRs for the mobile flow. Fictional eMSP `MY-DRV` authorizes external driver tokens and receives Active and Completed sessions and final CDRs from Laravel. Both simulators exchange OCPI 2.2.1 messages with Laravel over HTTP. The mobile demo saves simulated payment confirmations. See C:/EV_Charger/docs/ocpi-demo-charging.md.

## Implemented

- Authenticated `GET /ocpi/versions` and `GET /ocpi/2.2.1` discovery.
- Credentials endpoint `/ocpi/2.2.1/credentials`: GET retrieves current credentials, POST registers, PUT updates/rotates, DELETE unregisters.
- A one-hour bootstrap token, replaced after successful registration.
- Standard `Authorization: Token <base64-encoded credentials token>` headers and OCPI response envelopes.
- Partner identity validation against an operator-provisioned identity; callback discovery must succeed before credentials change.
- Incoming token hashes for lookup; incoming/outgoing tokens encrypted in Laravel's database and hidden from model serialization. No credentials printed by status commands or normal simulator logs.
- A pinned callback origin, disabled redirects, request timeouts, and preservation of current credentials when discovery fails.
- Row locking and authentication recheck to prevent a queued rotation/revocation request using credentials already replaced by another request.
- Local simulator performs authenticated discovery callbacks and verifies registration, invalid tokens, bootstrap revocation, duplicate rejection and rotation over HTTP.

## Run locally

1. Start the existing backend/database with `Scripts/Start-LocalBackend.ps1`.
2. In the backend `.env`, set `OCPI_DEMO_ENABLED=true` and `OCPI_BASE_URL=http://127.0.0.1:8000/ocpi`. If Laravel configuration was cached, clear it with `php artisan config:clear`.
3. Apply only the additive migration:

   `php artisan migrate --path=database/migrations/2026_10_29_000001_create_ocpi_partners_table.php`

   `php artisan migrate --path=database/migrations/2026_10_29_000002_create_ocpi_catalog_objects_table.php`

4. Prepare bootstrap credentials: `php artisan ocpi:prepare-demo`.
5. Run the separate simulated partner: `node tools/ocpi-partner/server.mjs --connect`.
6. Inspect connection metadata: `php artisan ocpi:connections`.
7. Receive stations and prices: `php artisan ocpi:sync-catalog` (or use **Refresh partner information** in the mobile app).

Keep Laravel and the simulator running. Port 8000 is Laravel; port 9000 is the simulator, bound only to 127.0.0.1. Start Expo from the mobile project and open Map -> Show partner chargers -> tap a pin. Provider details and prices appear in the map panel. Opening an OCPI URL in an ordinary browser should return 401 because these endpoints require partner authentication.

Normal startup now includes the already configured CPO simulator when `OCPI_DEMO_ENABLED=true`: run `Scripts/Start-LocalBackend.ps1` to start PostgreSQL, reuse or start port 9000, and serve Laravel. It preserves the existing simulator connection and session state. `-SkipOcpiSimulator` starts only the backend for initial OCPI setup or isolated backend work. If Laravel is already running but the provider was stopped, run `Scripts/Start-OcpiSimulator.ps1`, then `php artisan ocpi:sync-catalog`, and refresh provider information in the app. The helper checks that port 9000 belongs to the expected OCPI service and avoids duplicate processes. `-DriverProvider` starts the separately configured port-9001 simulator when needed.

Preparation never prints a token: it writes ignored `.local/ocpi-demo-bootstrap.json`. The simulator writes its own ignored `.local/ocpi-simulator-state.json` to survive restarts. These are local test secrets; do not commit or share them. Rerunning preparation while pending replaces the bootstrap token and expiry. It preserves a connected partner's credentials and upgrades the explicitly local MY-SIM demo identity to CPO for catalog exchange. Restarting the simulator with `--connect` refreshes discovery through Credentials PUT without duplicate registration.

`ocpi:connections` shows the saved registration state and timestamp, **not continuous partner availability**. A stopped simulator does not automatically mark a registration disconnected.

## Tests

Run `Scripts/Test-OcpiConnection.ps1` after migration. Tests require the existing `evcms_local` PostgreSQL database, use transactions, and roll back their fixtures. They fake external calls and never contact a real provider. Existing app regression checks remain `Scripts/Test-LocalRegistration.ps1` and the mobile `tests/auth-session.test.cjs`.

The live simulator check uses actual HTTP between two processes and leaves a single fictional partner connected. Delete/revocation is covered by automated backend tests without deleting the active demonstration connection.

Verified on 30 October 2026: the combined Laravel integration suite passed 31 tests / 201 assertions (12 connection, 12 catalog and 7 existing app tests). All 10 mobile data/authentication tests passed. `php tools/ocpi-partner/verify-catalog.php` passed actual-HTTP catalog exchange, changed price/status, outage/cache and missing-tariff checks, then restored the simulator catalog. No real provider connection was attempted.

## Deliberate first-milestone limits

- Demo endpoints are disabled by default, and always refuse operation outside Laravel `local`/`testing` environments. Loopback HTTP is a development exception; this is not a production HTTPS deployment.
- Laravel currently receives registration/rotation initiated by the simulator. A Laravel-initiated onboarding command and a user-facing partner-management screen are future work.
- Provisioning supports one approved role/identity per connection; a future real-provider implementation must accommodate agreed multi-role credentials and required functional modules.
- Simulator is a test initiator. It serves authenticated discovery and credential GET callbacks, but is not a complete symmetric Credentials implementation.
- Callback URLs are restricted to the provisioned origin. General public-provider onboarding needs reviewed HTTPS origins, DNS/IP protections, credential lifecycle/recovery and deployment policies before enabling external access.
- A successful registration is not proof of compatibility with an external provider. Locations/Tariffs pull exchange is verified against our local simulator only; Tokens synchronization is not implemented; CDR pull and bill verification cover the local demo pricing subset. Commands and Sessions cover the local start/stop demo subset only.
- A lost successful registration response can leave the parties out of sync. Automatic POST retries are intentionally avoided; credential recovery/re-provisioning needs an operator workflow before real-provider integration.
- No OCPI partner token is stored in the mobile app. Mobile requests will continue using their existing member login tokens.

## Catalog implementation

`CatalogSync` retrieves all pages of Tariffs and Locations from the approved partner origin. Requests have time/page/object bounds; redirects, malformed payloads, repeated/unsafe pagination links and older object snapshots are rejected. A database transaction replaces the visible snapshot only after both downloads validate. Stable app IDs are scoped to partner, kind, country, party and external ID. Incoming prices and known restrictions are validated before storage.

`MobileCatalog` maps saved data into member-facing station and connector details, including tax, billing increments, conditional prices and missing-price warnings. Failed refreshes preserve saved values and mark them stale; records older than 15 minutes or belonging to disconnected partners are also marked stale. The app uses `/api/mobile/roaming/locations`, `/locations/{uuid}/tariffs` and `/refresh`; all require member authentication. Manual refresh is limited to local simulated partners and throttled.

Simulator fixtures live in `tools/ocpi-partner/catalog.json`. The server reloads them on requests. Optional ignored `.local/ocpi-catalog-scenario.json` accepts `price`, `status`, `offline`, `removeTariff` and `removeStation` overrides for demonstrations. Delete that optional override file to return to the fixture. These are fictional stations and tax rates, not actual market prices.

Arrival test fixture (13 November 2026): `DEMO-ARRIVAL`, labelled **Demo Arrival Charger (Simulated)**, is at 3.146464, 101.695892, matching the phone's test arrival position. It has available 22 kW Type 2, 50 kW CCS2 and 50 kW CHAdeMO bays using existing simulated tariffs. It supports the existing OCPI command/session/CDR/payment simulation. After syncing the catalog, tap **Refresh nearby chargers** on Continue to charging and select this station. The CPO simulator on port 9000 must remain running. Catalog sync and the mobile list/detail responses were verified, and all 83 backend integration tests passed (738 assertions).

See `C:/EV_Charger/docs/ocpi-mobile-tariffs.md` for the mobile flow and acceptance checks. Existing station records retain their identities; partner locations now appear alongside them on the map using numeric coordinates and connector summaries from the member-only list endpoint. Available connectors can now start a clearly labelled demo session. New completed demo sessions now expose a verified final CDR and itemized simulated bill through GET /api/mobile/roaming/sessions/{uuid}/bill. No payment action is attached. See C:/EV_Charger/docs/ocpi-demo-charging.md for supported pricing, rounding and limits.

## Specification references

- [OCPI 2.2.1 Versions](https://github.com/ocpi/ocpi/blob/release-2.2.1-bugfixes/version_information_endpoint.asciidoc)
- [OCPI 2.2.1 Credentials](https://github.com/ocpi/ocpi/blob/release-2.2.1-bugfixes/credentials.asciidoc)
- [OCPI 2.2.1 Transport and authorization](https://github.com/ocpi/ocpi/blob/release-2.2.1-bugfixes/transport_and_format.asciidoc)

## Inbound roaming demo

Laravel acts as the charging network, MY-FYP, for a separate fictional driver provider, MY-DRV. The new simulator mode uses port 9001 and its own connection credentials. The existing partner charger simulator uses port 9000.

With the local Laravel backend and database running, open a terminal in `C:/evcms-web/ev-charging-backend`:

```powershell
php artisan migrate --path=database/migrations/2026_11_11_000002_create_ocpi_inbound_demo_sessions_table.php
php artisan migrate --path=database/migrations/2026_11_11_000003_add_inbound_demo_delivery.php
php artisan ocpi:prepare-demo --driver-provider
node tools/ocpi-partner/server.mjs --driver-provider --connect
```

Keep that terminal running. In another terminal in the same folder:

```powershell
php artisan ocpi:demo-roaming-start FYP-DEMO-RFID
php artisan ocpi:demo-roaming-start INVALID-RFID
php artisan ocpi:demo-roaming-start FYP-BLOCKED-RFID
```

The first command simulates a tap at the fictional FYP station, saves the provider's authorization reference, and sends an **Active** Session to MY-DRV. The other two are rejected without creating a session. The simulator and Laravel exchange their connection credentials separately through ignored local files.

For a session that already exists, replace the example value below with its ID:

```powershell
$sessionId = 'YOUR-SESSION-ID'
php artisan ocpi:demo-roaming-sync $sessionId
php artisan ocpi:demo-roaming-sync $sessionId --stop
```

The first command sends or confirms **Active**. The second completes the session, sends **Completed**, then sends one final CDR. A failed delivery can be retried with the sync command. MY-DRV retains both session snapshots and one immutable CDR per session in `.local/ocpi-driver-received.json`. A retry keeps the original bill and CDR ID. The test uses 12 kW of simulated power for up to one hour and a fictional tariff of RM 0.60/kWh before 6% tax.

## Demo billing milestone (30 October 2026)

Update (11 November 2026): the normal mobile Home totals and Session History now use member-scoped /api/mobile/charging/dashboard, /charging/history and /charging/history/{source}/{id}. These combine completed local and OCPI records without copying them into payment tables. Simulation provenance remains visible. The earlier separate Demo/App views described below are superseded. ChargingRecordsTest covers mixed pagination, ownership, totals, missing readings and zero-cost bills. The live verification script also checks that a completed simulated session appears once in the combined app view with its verified bill. Real-provider connection and charging/billing interoperability still need implementation and testing when a test environment becomes available.

History follow-up (31 October): GET /api/mobile/roaming/history provides member-scoped completed demo records with saved bill summaries and 20-item cursor pagination. It reads saved data without upstream requests. The mobile Session History screen keeps Demo sessions and App sessions separate and links each demo entry to its existing session/bill screen. Three backend tests cover privacy, bill states and pagination across new insertions; the live HTTP smoke test also verifies completed history.

Dashboard follow-up (31 October): GET /api/mobile/roaming/dashboard returns only the authenticated member's completed simulated totals, verified bill cost, pending bill identities and a labelled demo CO₂ assumption. It does not change native charging/payment aggregates. Home displays these separately through its Demo sessions/App sessions switch. See the mobile demo guide for calculation units, pending-bill recovery and validation.

Apply migration 2026_10_30_000002_create_ocpi_charge_records_table.php and restart the simulator with --connect to discover its CDRs endpoint. Start-time pricing snapshots and accepted final records are persisted separately from real charging/payment tables. The member-only bill route returns pending, unavailable or ready; raw CDR token data stays private. Old sessions without snapshots cannot be billed retrospectively.

Verified: 52 Laravel integration tests / 395 assertions, 17 mobile tests, 6 simulator billing tests, Android development export and the actual-HTTP charging/billing smoke test. The smoke test includes CDR delay, outage and cached bill retrieval. No physical device UI or real-provider interoperability was tested.
