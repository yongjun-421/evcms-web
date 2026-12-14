# EV charging backend and OCPI prototype

This repository contains the current Laravel backend used by Wong Yong Jun's EV Charger mobile application, the simulated OCPI services, and the inherited web frontend.

## Source folders

- `ev-charging-backend/`: Laravel application, routes, database migrations/seeders and integration tests.
- `ev-charging-backend/app/Services/Ocpi/`: partner discovery, catalogue exchange, charging sessions, final charge records, billing and inbound roaming demonstration.
- `ev-charging-backend/tools/ocpi-partner/`: Node.js CPO simulator, external-driver receiver and simulator tests.
- `ev-charging-backend/Scripts/`: local backend, simulator and demo-worker startup helpers.
- `ev-charging-frontend/`: inherited web application source.

The mobile application is maintained separately at https://github.com/yongjun-421/EV_Charger.

## Preparing another computer

Install a compatible PHP runtime (the Laravel manifest requires PHP 8.2 or newer), Composer, Node.js and PostgreSQL. Install application dependencies from the retained Composer/npm manifests and lock files. Copy each required `.env.example` to a local `.env` and configure the database, application key and external-service settings for that installation. Database migrations and seeders are included; local database contents and historical member/payment records are not.

The existing Windows `Start-LocalBackend.cmd` helper expects a previously prepared local PostgreSQL installation and data directory under `ev-charging-backend/.local/`. Those runtime files are deliberately excluded from this source repository. A fresh clone therefore needs local database/service preparation before that helper can run. A separately installed PostgreSQL server can also be used with the corresponding Laravel environment settings and normal Artisan startup.

Refer to `ev-charging-backend/LOCAL_DEVELOPMENT.md`, `OCPI_CONNECTION.md` and the current startup scripts for the local workflow. Some older notes contain historical LAN addresses or routing settings; use the current configuration files and your actual network address. The simulator needs its own initial local connection setup; its saved credentials and state are not distributed with the source.

Google Routes and Stripe test payments require your own configured keys. The current charging-provider and battery behaviour is simulated. Live company OCPI acceptance, physical charger control and commercial settlement are not claimed.

## Additional downloaded-copy features

The source update includes per-bay charging queues with expiring turns and missed-turn acknowledgement, a member-specific monthly charging budget, and simulated RFID session-start handling. The RFID identifiers in this demonstration are synthetic member-bound cards, not a physical reader integration.

These features require the migrations `2026_12_11_000001_create_charging_queue_and_budgets.php` and `2026_12_11_000002_create_missed_charging_turns.php`. After configuring and backing up the intended installation database, apply pending migrations with `php artisan migrate` before using the new routes. The upload does not apply migrations to an existing database automatically.

## Submission contents

This upload includes application source, dependency manifests/lock files, environment templates, database migrations/seeders, tests and simulator source. It excludes installed dependencies, the running PostgreSQL database, downloaded PostgreSQL/Mailpit binaries, simulator connection state, real environment files, account-detail notes, caches, runtime uploads and logs.

The first published commit is a clean source snapshot. Earlier local development history was retained locally instead of publishing commits containing runtime/database files. The retained source builds on the senior/team Laravel and web projects; it is not a claim that all inherited modules were originally written by the current author.
