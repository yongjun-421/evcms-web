# Local mobile app setup

## Simulated charging targets

Trip Planner passes its vehicle, starting battery and target battery to the charging screen. Planned arrivals show these as read-only details. Targets must be above the starting percentage and at most 100%.

The fictional OCPI provider receives an authenticated, loopback-only `/simulation/charging-targets` setup request before the standard OCPI `START_SESSION` command. This setup endpoint is a simulator extension, not an OCPI module. Its timer caps delivered energy, completes the session and generates the final CDR at the target even when the mobile app is closed. The target is immutable after setup; existing charging energy is never rewritten.

Fictional local chargers are reconciled by `php artisan demo:watch-charging`. `Scripts/Start-LocalBackend.ps1` starts this hidden worker automatically. An already running backend can start it using `Scripts/Start-DemoCharging.ps1`. Worker logs and its PID are in the ignored `.local` directory. `php artisan demo:watch-charging --once` performs one reconciliation. Real hardware and non-demo charging are excluded from this worker.

Newly saved trips retain their target in `target_battery_percent`. Older saved trips have no recorded target and should be planned and saved again to preserve the chosen limit.

This computer has PostgreSQL 17.11 from the [EDB Windows distribution](https://www.enterprisedb.com/download-postgresql-binaries), stored in `.local/pgsql`.
The fresh `evcms_local` database contains the project schema, without demo accounts or charging stations.

## Start after restarting Windows

Double-click `Start-LocalBackend.cmd` in this folder. It starts PostgreSQL if needed, then serves Laravel on port 8000. Keep that window open.

In a second terminal, start the mobile app:

```powershell
cd C:\EV_Charger
npx expo start --dev-client --lan
```

Use the same Wi-Fi on the computer and phone. The mobile API address in `C:\EV_Charger\src\api\client.tsx` currently uses `192.168.50.4`.
If the computer's Wi-Fi IPv4 address changes, update that address and the backend `.env` `APP_URL`, then restart both servers.

Open `http://192.168.50.4:8000/api/mobile/test` in the phone browser to check connectivity. It should return a message saying the mobile API is active.
Then reload the app, register with your own email and password, and log in. The referral field is optional.

The startup script uses Laravel's `--no-reload` option to retain the Windows environment needed by PHP. PHP source changes are still picked up; restart the backend after changing `.env`.

## Local settings and data

Partner bookmarks and simulated future bookings use `2026_11_13_000002_add_partner_bookmarks.php` and `2026_11_13_000003_create_partner_reservations.php`. Both migrations have been applied locally. On another installation, apply each with `php artisan migrate --path=database/migrations/FILENAME.php` before using those features. See `C:/EV_Charger/docs/partner-bookmarks-reservations.md` for the app-managed simulation boundary and acceptance checks.

Saved charger identity: apply `php artisan migrate --path=database/migrations/2026_11_13_000001_preserve_waypoint_ocpi_location.php` on another installation before saving new OCPI trip references. This has already been applied to this computer's local database. It adds nullable `waypoints.ocpi_location_id`; earlier trips remain usable, but an OCPI selection that was never stored must be planned and saved again.

Trip recommendations now run in Laravel at POST /api/mobile/trips/recommendations. Road directions use the public OSRM development server with one shared request at a time, at least 1.05 seconds between requests, and ten-minute caching. The host can be configured with TRIP_ROUTING_BASE_URL. Apply database/migrations/2026_11_12_000001_allow_unknown_trip_cost.php so trips can save an unknown charging estimate. No separate Python routing process is needed for this implementation.

- `.env`: generated application key and database connection credentials.
- `.local/pgdata`: actual PostgreSQL data; retain this folder to retain accounts.
- `.local/admin-password.txt`: local database administrator credential.
- `.local/postgres.log`: database server log.
- `storage/logs/laravel.log`: backend log.

The `.env` and `.local` paths are excluded from Git. PostgreSQL listens only on `127.0.0.1:5432`; the phone connects through the Laravel API on port 8000.
Email and broadcasting currently write to logs. Payment, Firebase, Maps, real chargers, and live chat require their own configuration; creating this database does not configure those integrations.

## Verify registration

With PostgreSQL running:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File Scripts/Test-LocalRegistration.ps1
```

The tests cover registration with omitted/null/valid/invalid referral codes, duplicate emails, account-related records, successful login, and rejected passwords. Test records are rolled back.

## Stop

Press Ctrl+C in the backend window to stop its HTTP server. PostgreSQL remains running until Windows shuts down or you stop it from this folder:

```powershell
.\.local\pgsql\bin\pg_ctl.exe -D .local/pgdata -m fast -w stop
```
