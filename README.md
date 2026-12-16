# Porichorja

**The web platform for the Sheba non-invasive community medical device.**
Team Xero — Bangladesh.

Porichorja connects the Sheba device to the cloud: the device measures 7 health
parameters, sends them over HTTPS, and the platform stores each reading,
screens it for risk, and shows it to the right person — the patient, a doctor,
a clinic operator or an administrator.

---

## Table of contents

- [What it does](#what-it-does)
- [The 7 measured parameters](#the-7-measured-parameters)
- [Repository layout](#repository-layout)
- [Roles](#roles)
- [Local setup](#local-setup)
  - [1. Prerequisites](#1-prerequisites)
  - [2. PostgreSQL](#2-postgresql)
  - [3. The Laravel web app](#3-the-laravel-web-app)
  - [4. The FastAPI screening service](#4-the-fastapi-screening-service)
  - [5. The device simulator](#5-the-device-simulator)
- [Running the tests](#running-the-tests)
- [Checking it yourself](#checking-it-yourself)
- [The device API](#the-device-api)
- [Deployment to Render and Neon](#deployment-to-render-and-neon)
- [Security notes](#security-notes)
- [What this is not](#what-this-is-not)

---

## What it does

1. A **clinic operator** registers a patient, records their **consent**, and
   starts a **measurement session**.
2. The **Sheba device** (or the simulator) uploads the 7 readings for that
   session. Uploads are safe to retry — the same session UUID or the same
   parameter never creates a second record.
3. The Laravel app calls the **FastAPI screening service**, which returns a
   risk screening result. The result is stored on the session.
4. The **patient** sees their latest readings, their history, trend charts and
   can download a report. A **doctor** sees the readings that were flagged for
   review and can write notes. An **admin** manages users, clinics and
   devices, and sees usage and revenue.
5. Each measurement is **billed at 10 BDT** through a mock payment flow.

Offline operation: when the clinic has no internet the device (or simulator)
keeps the readings in a local queue and syncs them later. Nothing is lost.

---

## The 7 measured parameters

These are the parameters the Sheba device measures. The reference ranges are
clinical reference ranges used for **risk screening** — they are not a model
and not a diagnosis. They live in one place (`ml/app/parameters.py`) so a
clinician can review and adjust them.

| Parameter | Key | Unit | Normal range | Risk direction |
|---|---|---|---|---|
| Systolic blood pressure | `systolic_bp` | mmHg | 90–120 | high |
| Diastolic blood pressure | `diastolic_bp` | mmHg | 60–80 | high |
| Pulse rate | `pulse_rate` | bpm | 60–100 | high |
| Blood glucose | `blood_glucose` | mg/dL | 70–140 | high |
| Blood oxygen saturation | `spo2` | % | 95–100 | **low** |
| Body temperature | `body_temperature` | °C | 36.1–37.5 | high |
| Respiration rate | `respiration_rate` | breaths/min | 12–20 | high |

Each reading is classified as `normal`, `borderline` or `high_risk`. A reading
outside the physiological validity bounds (for example a pulse rate of 400) is
flagged as implausible rather than silently accepted.

> **Note on the device screen.** The slides describe a graphical user
> interface on the device. The parameters, units and ranges above are the
> values this platform stores and screens. If the hardware measures a
> different set, the change is confined to `ml/app/parameters.py` and the
> matching validation bounds in
> `web/app/Http/Controllers/Api/DeviceApiController.php`.

---

## Repository layout

```
porichorja/
├── web/                    Laravel 13 + Inertia + React + Tailwind + Recharts
│   ├── app/
│   │   ├── Http/Controllers/
│   │   │   ├── Admin/      Admin: users, clinics, devices, usage
│   │   │   ├── Api/        Device-facing API
│   │   │   ├── Auth/       Session sign in/out
│   │   │   └── …           Operator, Doctor, Patient, Payment, Report, Live
│   │   ├── Models/         Eloquent models
│   │   ├── Policies/       Authorization rules for health records
│   │   └── Services/       AuditLogger, ScreeningService
│   ├── database/migrations Full schema (11 Porichorja tables)
│   ├── resources/js/       React pages, components, i18n
│   └── routes/             web.php, api.php
├── ml/                     FastAPI risk screening service
│   ├── app/parameters.py   The 7 parameters and their reference ranges
│   ├── app/screening.py    Threshold rules behind the ScreeningEngine seam
│   ├── app/main.py         HTTP API
│   └── tests/              pytest suite
├── simulator/              ESP32 simulator with an offline queue
│   ├── simulator.py
│   └── tests/
├── scripts/smoke_check.py Signs in as each role and checks every page
│   └── validate_render_blueprint.py  Checks render.yaml against Render's schema
├── docker/                 Shared Docker assets for Render
├── render.yaml             Render blueprint for both web services
└── .dockerignore           Build-context exclusions (must stay at the root)
```

---

## Roles

| Role | What they can do |
|---|---|
| **Patient** | See only their own readings, history, trends and reports |
| **Doctor** | Patients and flagged readings at their own clinic; write review notes |
| **Clinic operator** | Register patients, record consent, start sessions, record payments at their own clinic |
| **Admin** | Manage users, clinics and devices; see usage and revenue across the platform |

Authorization is enforced on the server. The navigation shown in the browser is
a convenience only — every record access goes through a policy check.

---

## Local setup

### 1. Prerequisites

| Tool | Version used | Check |
|---|---|---|
| PHP | 8.3+ (8.5 tested) | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | 20+ (24 tested) | `node -v` |
| Python | 3.10+ (3.12 tested) | `python --version` |
| PostgreSQL | 14+ (16 tested) | `psql --version` |

PHP needs the `pdo_pgsql` extension.

### 2. PostgreSQL

Create the database and the application user:

```bash
createuser porichorja --pwprompt
createdb porichorja --owner porichorja
```

### 3. The Laravel web app

```bash
cd web

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Edit `web/.env`:

```dotenv
APP_NAME=Porichorja
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=porichorja
DB_USERNAME=porichorja
DB_PASSWORD=your_password_here

ML_SERVICE_URL=http://127.0.0.1:8001
ML_SERVICE_TOKEN=local_dev_ml_token_1234567890
```

> `ML_SERVICE_TOKEN` must match the token the screening service uses. Pick any
> long random string for both. A quick one:
> `php -r "echo bin2hex(random_bytes(32));"`

Then create the schema and the demo data:

```bash
php artisan migrate
php artisan db:seed
```

Finally, start the dev server in one terminal:

```bash
cd web
php artisan serve
```

The app is now at **http://localhost:8000**.

### 4. The FastAPI screening service

In a second terminal:

```bash
cd ml

python -m venv .venv
# Windows:      .venv\Scripts\activate
# macOS/Linux:  source .venv/bin/activate

pip install -r requirements.txt

# The token must match ML_SERVICE_TOKEN in web/.env
export ML_SERVICE_TOKEN=local_dev_ml_token_1234567890   # Windows: $env:ML_SERVICE_TOKEN="..."

uvicorn app.main:app --host 127.0.0.1 --port 8001 --reload
```

Check it is alive:

```bash
curl http://127.0.0.1:8001/health
```

```json
{
  "status": "ok",
  "service": "porichorja-risk-screening",
  "engine": "threshold-rules",
  "screening_type": "rule_based_threshold",
  "is_diagnosis": false
}
```

### 5. The device simulator

In a third terminal:

```bash
cd simulator

# Find the API key of the demo device:
cd ../web && php artisan porichorja:device-key
```

Copy the `sk_...` key it prints, then:

```bash
cd ../simulator

python simulator.py \
  --api-url http://127.0.0.1:8000 \
  --api-key sk_YOUR_KEY_HERE \
  --patient-code PT-0001 \
  --readings elevated_bp
```

The simulator generates 7 readings, opens a session, uploads the readings and
the screening result appears on the session.

Simulate an offline clinic and sync later:

```bash
# Queue the reading without contacting the server (server is unreachable).
python simulator.py --api-url http://127.0.0.1:9999 --api-key sk_... --offline

# Later, deliver everything that is queued.
python simulator.py --sync-only --api-url http://127.0.0.1:8000 --api-key sk_...
```

Profiles: `normal`, `elevated_bp`, `low_spo2`, `high_glucose`, `fever`.

---

## Running it with Docker

Both services build from the **repository root** as the Docker context, because
the Dockerfiles copy `web/`, `ml/` and `docker/` from there. The
`.dockerignore` therefore has to stay at the root of the repository.

```bash
# The screening service
docker build -f ml/Dockerfile -t porichorja-ml .
docker run --rm -p 8000:8000 \
  -e ML_SERVICE_TOKEN=change-me \
  porichorja-ml

# The web application
docker build -f web/Dockerfile -t porichorja-web .
docker run --rm -p 8000:8000 \
  -e APP_ENV=production \
  -e APP_KEY=base64:... \
  -e APP_URL=http://127.0.0.1:8000 \
  -e DB_CONNECTION=pgsql \
  -e DB_HOST=127.0.0.1 -e DB_PORT=5432 \
  -e DB_DATABASE=porichorja \
  -e DB_USERNAME=porichorja -e DB_PASSWORD=... \
  -e ML_SERVICE_URL=http://host.docker.internal:8000 \
  -e ML_SERVICE_TOKEN=change-me \
  -e RUN_MIGRATIONS=true \
  porichorja-web
```

The web container runs nginx in front of php-fpm under supervisor. The
supervisor `prepare` step waits for the database, runs the migrations and
builds the cached configuration *before* nginx starts accepting traffic.

On Linux, add `--add-host=host.docker.internal:host-gateway` so the container
can reach the screening service on the host.

---

## Running the tests

Three suites. All of them should pass before you push.

```bash
# Laravel — auth, roles, authorization, device API, workflows, billing
cd web
php artisan test

# Screening service — engine rules and the HTTP contract
cd ml
python -m pytest

# Simulator — offline queue and retry behaviour
cd simulator
python -m unittest discover -s tests

# The Render blueprint against Render's published JSON schema
pip install jsonschema pyyaml
python scripts/validate_render_blueprint.py
```

Expected results at the time of writing:

| Suite | Result |
|---|---|
| `php artisan test` | 75 passed (334 assertions) |
| `python -m pytest` | 33 passed |
| `python -m unittest discover -s tests` | 16 passed |
| `python scripts/validate_render_blueprint.py` | SCHEMA VALID |

There is also an end-to-end smoke check that signs in as each demo role and
requests every page that role can reach. Start the dev server first:

```bash
python scripts/smoke_check.py --base-url http://127.0.0.1:8000
```

```
=== admin (admin@porichorja.test) ===
  [ok]   login
  [ok]   /dashboard -> 200
  ...
Checked 16 pages, 0 problem(s).
```

---

## Checking it yourself

### Demo accounts

All demo accounts use the password **`password`**.

| Email | Role | Clinic |
|---|---|---|
| `admin@porichorja.test` | Admin | all clinics |
| `doctor@porichorja.test` | Doctor | Dhaka |
| `doctor2@porichorja.test` | Doctor | Chattogram |
| `operator@porichorja.test` | Clinic operator | Dhaka |
| `operator2@porichorja.test` | Clinic operator | Chattogram |
| `patient@porichorja.test` | Patient | Dhaka |

### Walkthrough

1. **Sign in** at http://localhost:8000 as `operator@porichorja.test`.
2. Go to **Patients**. Click **Register patient**, fill in the form and save.
   The new patient gets a code like `PT-0007`.
3. Open the patient and **record consent**. Then **start a measurement**.
   Note the session UUID.
4. In the simulator, upload readings for that patient code:

   ```bash
   python simulator.py --api-url http://127.0.0.1:8000 --api-key sk_... \
       --patient-code PT-0007 --readings elevated_bp
   ```

5. The session page updates by itself — readings appear as the device uploads
   them, along with the screening outcome.
6. **Download the report** from the session page. It states clearly that it is
   risk screening, not a diagnosis.
7. Sign in as `doctor@porichorja.test` and open **Flagged** to see the same
   session listed with the parameters that fell outside range. Write a review
   note.
8. Sign in as `patient@porichorja.test` to see the patient dashboard with
   trend charts.
9. Switch the language with the dropdown in the header — the whole interface
   moves between English and বাংলা.

### Turn on the Bangla interface

The language dropdown in the header switches the interface between English and
Bangla. The choice is stored on the user record and in the session.

---

## The device API

Base path: `/api/v1`. Every request needs the device's own token:

```
Authorization: Bearer sk_...
```

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/api/v1/device/session` | Open a measurement session |
| `POST` | `/api/v1/device/readings` | Upload the 7 readings |
| `POST` | `/api/v1/device/heartbeat` | Report that the device is alive |

Open a session:

```json
POST /api/v1/device/session
{
  "session_uuid": "0192f8a1-1111-7000-8000-000000000001",
  "patient_code": "PT-0001",
  "operator_email": "operator@porichorja.test"
}
```

Upload readings:

```json
POST /api/v1/device/readings
{
  "session_uuid": "0192f8a1-1111-7000-8000-000000000001",
  "readings": {
    "systolic_bp": 118,
    "diastolic_bp": 76,
    "pulse_rate": 70,
    "blood_glucose": 95,
    "spo2": 98,
    "body_temperature": 36.8,
    "respiration_rate": 15
  }
}
```

### Duplicate-safe retries

Both endpoints are idempotent, which is what makes the offline queue safe:

- Sending the same `session_uuid` twice **returns the existing session** with
  `"duplicate": true` and creates nothing new.
- Sending the same parameter twice **keeps the first value** and reports it as
  a duplicate rather than overwriting or duplicating the row.
- A device can only write to sessions it opened, and only for patients at its
  own clinic.

### Validation

Every value is checked against plausible physiological bounds before it is
stored. An unknown parameter or an implausible value is rejected with `422`
and nothing is written.

---

## Deployment to Render and Neon

Two Docker web services on Render, one PostgreSQL database on Neon.

> **Shorter path:** the repository contains a `render.yaml` blueprint that
> creates both services with the right build settings. See
> [Deploy with the blueprint](#deploy-with-the-blueprint) below, or follow the
> manual steps.

### Step 1 — create the Neon database

1. Sign in at https://console.neon.tech and create a project.
2. Choose a region close to your Render region (for example Singapore for
   Bangladesh).
3. Create a branch and a database.
4. Neon gives you a **pooled connection string**. Copy it.

   ```
   postgresql://USER:PASSWORD@HOST/DBNAME?sslmode=require
   ```

   For migrations use the **direct** (non-pooled) connection string, because
   PgBouncer's transaction pooling is not compatible with schema changes.
   Neon shows both under **Connection Details**.

### Step 2 — create the screening service on Render

1. In Render, choose **New → Web Service** and connect the repository.
2. Settings:
   - **Name:** `porichorja-ml`
   - **Runtime:** Docker
   - **Dockerfile path:** `ml/Dockerfile`
   - **Docker context:** the repository root (leave as `.`)
   - **Health check path:** `/health`
3. Add the environment variable:
   - `ML_SERVICE_TOKEN` — a long random string. **Use the same value in the
     web service.**
4. Click **Create Web Service** and wait for the deploy to finish.
5. Note the URL, for example `https://porichorja-ml.onrender.com`.

> The free plan sleeps after inactivity. The first request after a sleep takes
> a few seconds longer. The screening service fails *closed* — if the token is
> missing it refuses requests rather than screening without authentication.

### Step 3 — create the web service on Render

1. **New → Web Service**, same repository.
2. Settings:
   - **Name:** `porichorja-web`
   - **Runtime:** Docker
   - **Dockerfile path:** `web/Dockerfile`
   - **Docker context:** the repository root
   - **Health check path:** `/up`
3. Add the environment variables:

   | Variable | Value |
   |---|---|
   | `APP_NAME` | `Porichorja` |
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `APP_KEY` | generated in step 4 |
   | `APP_URL` | `https://porichorja-web.onrender.com` |
   | `LOG_CHANNEL` | `stderr` |
   | `DB_CONNECTION` | `pgsql` |
   | `DB_HOST` | Neon host (from the connection string) |
   | `DB_PORT` | `5432` |
   | `DB_DATABASE` | Neon database name |
   | `DB_USERNAME` | Neon user |
   | `DB_PASSWORD` | Neon password |
   | `ML_SERVICE_URL` | `https://porichorja-ml.onrender.com` |
   | `ML_SERVICE_TOKEN` | the same token as the ML service |
   | `RUN_MIGRATIONS` | `true` |
   | `SEED_DEMO_DATA` | `false` |
   | `SESSION_SECURE_COOKIE` | `true` |
   | `SESSION_DOMAIN` | leave empty |
   | `TRUSTED_PROXIES` | `*` |

4. Generate `APP_KEY` and paste it into the Render dashboard:

   ```bash
   php artisan key:generate --show
   ```

5. Deploy. The container runs `php artisan migrate --force` before serving.
6. Open `https://porichorja-web.onrender.com`. The first visitor sees the
   sign-in screen.

### Step 4 — seed demo data (optional)

Set `SEED_DEMO_DATA=true` in the web service environment, save, and let
Render redeploy. Then set it back to `false`.

Or run it from your machine against the Neon database:

```bash
cd web
# Put the Neon connection details in .env first.
php artisan db:seed --force
```

**In production, create real users from the admin UI instead of using the demo
accounts, and change the demo passwords.**

### Step 5 — connect a device

1. Sign in as the admin, open **Devices**, and register the device with the
   serial number burned into its firmware.
2. The API key is shown once. Copy it into the device configuration, or
   recover it with:

   ```bash
   php artisan porichorja:device-key SHEBA-DHK-0001
   ```

3. Point the device at `https://porichorja-web.onrender.com/api/v1`.

### Step 6 — keep the demo data out of production

`SEED_DEMO_DATA` defaults to `false` in `docker/start.sh`, so a normal deploy
never seeds. Only the demo password `password` exists if you seed manually.

### Deploy with the blueprint

`render.yaml` in the repository root defines both services. It is validated
against Render's published schema:

```bash
pip install jsonschema pyyaml
python scripts/validate_render_blueprint.py
# SCHEMA VALID against https://render.com/schema/render.yaml.json
```

In the Render dashboard:

1. **New → Blueprint** and point it at `github.com/hrithik220/PORICHORJA`.
2. Render reads `render.yaml` and creates `porichorja-ml` and `porichorja-web`.
3. Render prompts for every variable marked `sync: false` in the blueprint.
   Fill them in:

   | Variable | Service | Value |
   |---|---|---|
   | `ML_SERVICE_TOKEN` | both | the same random string in both services |
   | `APP_KEY` | web | `php artisan key:generate --show` |
   | `APP_URL` | web | the public URL of `porichorja-web` |
   | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | web | the Neon details |
   | `ML_SERVICE_URL` | web | the public URL of `porichorja-ml` |

4. Both services build from the repository root as the Docker context, so the
   Dockerfiles can copy `web/`, `ml/` and `docker/`.

> Render only prompts for `sync: false` values during the **initial** Blueprint
> creation. Later changes to those variables have to be made by hand in the
> Render dashboard.

### Deploying from the command line instead

Render also has a CLI:

```bash
npm install -g @render/cli
render login
```

### Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| Migrations fail at deploy | Using the pooled Neon connection string | Use the direct connection string for `DB_HOST` |
| Screens never complete | `ML_SERVICE_TOKEN` differs between the services | Set the same value in both |
| Screens show "rejected this application's credentials" | Same as above | Same as above |
| 419 on every form | `APP_KEY` changed after sessions were issued | Set a stable `APP_KEY` |
| Pages load but assets 404 | The frontend build did not run | Confirm the Docker context is the repo root, not `web/` |
| The audit log shows the proxy address, not the patient | `TRUSTED_PROXIES` is unset | Set `TRUSTED_PROXIES=*` on the web service |
| The container restarts in a loop | The database is unreachable | Check `DB_HOST` and the Neon firewall |
| First request after a while is slow | The free plan slept | Expected; the next request is fast |

---

## Security notes

- **Authorization on every record.** Patient and session access goes through
  `PatientPolicy` and `MeasurementSessionPolicy`. Staff are scoped to their own
  clinic; a patient sees only their own data.
- **Audit log.** Every read and write of health data is recorded in
  `audit_logs` with the acting user or device, the subject record, the IP
  address and a timestamp. The audit context never contains raw readings.
  Behind a reverse proxy the address comes from `X-Forwarded-For`, so
  `TRUSTED_PROXIES` must be set or the log would record the proxy instead of
  the patient.
- **Per-device tokens.** Each device has its own key. A device can only act
  within its own clinic and only on sessions it opened.
- **Shared service token.** The screening service authenticates the Laravel
  backend with a bearer token that never reaches the browser. The service
  fails closed when no token is configured.
- **No secrets in the repository.** `.env` files, the simulator queue and the
  built assets are git-ignored. `web/.env.example` documents the variables
  without any values.
- **Deactivated accounts.** A deactivated account is signed out and redirected
  to the login screen, so a `403` cannot be used to discover which accounts
  exist.
- **Production error handling.** `display_errors` is off in
  `docker/php-production.ini`, so stack traces are not shown to users.

---

## What this is not

- **There is no trained model and no dataset.** The screening service applies
  fixed threshold rules. The rules live behind the `ScreeningEngine`
  protocol, so a real model can replace them by changing one line in
  `ml/app/main.py` — the HTTP contract stays the same.
- **No accuracy figures are published anywhere.** The slides mention 86%
  accuracy and 7.6% variance; those numbers are not reproduced here because
  no validated Sheba dataset exists to support them.
- **The results are risk screening, not diagnosis.** The user interface, the
  report and the API all say so. A doctor reviews the flagged readings.
- **Payments are mocked.** There is no real payment gateway. No card or
  wallet details are collected. The transaction reference is prefixed
  `MOCK-`.
- **Live updates use polling, not WebSockets.** Clinics have unreliable
  internet, and a failed poll is easier to recover from than a dropped
  WebSocket connection.

---

## Licence

Built by Team Xero for the Sheba community medical device.
