# CargoTrace — Global Shipment Visibility & Tracking Platform

**Author:** Nisyatul Febrina  
**Course:** Web Programming 2 (UAS Final Project — Individual Portfolio)  
**Stack:** Laravel 10 (PHP 8.1+), MySQL 8+ (SQLite supported for tests), Laravel Sanctum, Blade, Tailwind CSS, Leaflet.js + OpenStreetMap, Chart.js

---

## 1. Problem & Solution

### Problem Statement
Logistics teams and customers often suffer from fragmented shipment information:
- Shipment statuses are scattered across carrier portals and spreadsheets.
- Customers lack a unified chronological timeline and route visualization for their cargo.
- Delays and operational exceptions (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, etc.) are detected too late without centralized alerts.
- Operations staff need an analytics-driven dashboard to prioritize interventions.

### CargoTrace Solution
CargoTrace provides a centralized, role-based shipment visibility platform that enforces strict backend business rules:
- **Shipment Lifecycle State Machine:** Validated status transitions (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> OUT_FOR_DELIVERY -> DELIVERED`, plus `CANCELLED` before transit completion). Terminal states cannot revert.
- **Append-Only Tracking Timeline:** Historical tracking events preserve every milestone and exception chronologically without overwriting prior events.
- **Deterministic ETA & Delay Engine:** Evaluates estimated/actual arrival against expected arrival, calculates exact delay hours, classifies severity (`LOW` 0–6h, `MEDIUM` >6–24h, `HIGH` >24h), and checks the configurable group delay threshold (`12h` default).
- **Exception Management Workflow:** Dedicated `/exceptions` operational queue plus shipment-level tracking of `OPEN -> INVESTIGATING -> RESOLVED` exceptions with detection/resolution timestamps, actors, and customer notifications.
- **Interactive Map & External APIs:** Uses **Leaflet.js + OpenStreetMap** for route visualization and **Laravel HTTP Client** for **OpenStreetMap Nominatim (Geocoding)** and **Open-Meteo / OpenWeatherMap (Weather)** with timeout & failure handling.
- **Role-Based Access Control (RBAC):** Server-side authorization via middleware and policies for `admin`, `operator`, and `customer`, including Admin CRUD for users, carriers, locations, audit log filtering, and system settings.

---

## 2. Group Scenario Configuration

CargoTrace supports group-specific operational parameters via `.env` and Admin **System Settings** (`/admin/settings`):
- **Default Scenario:** `Group A - Southeast Asia to Europe`
- **Configurable Delay Threshold:** `12` hours (`CARGOTRACE_DELAY_THRESHOLD_HOURS=12`, changeable in UI or `.env` to `18`, `24`, etc.)
- **Primary KPI Focus:** `On-Time Delivery Rate`

---

## 3. Tech Stack & Architecture

- **Backend:** Laravel 10, Service Layer (`ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`, `ExternalApiService`, `DashboardService`, `AuditService`, `NotificationService`, `ShipmentQueryService`)
- **Database:** MySQL 8+ with Eloquent ORM, foreign keys, unique constraints, indexes, and soft deletes on `shipments`
- **API & Auth:** Laravel REST API + Laravel Sanctum token authentication + Session authentication for Blade UI
- **Frontend:** Blade templates, Tailwind CSS, Vanilla JavaScript + Fetch API, Leaflet.js + OpenStreetMap, Chart.js
- **Testing:** PHPUnit feature test suite using isolated SQLite `:memory:` database

See [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) and [`docs/ERD_AND_DATA_DICTIONARY.md`](docs/ERD_AND_DATA_DICTIONARY.md) for diagrams and full schema documentation.

---

## 4. Local Setup & Installation

### Prerequisites
- PHP 8.1+ (with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `zip`)
- Composer 2+
- MySQL 8+ (or MariaDB 10.6+)

### Steps
```bash
# 1. Install PHP dependencies
composer install

# 2. Configure environment
cp .env.example .env
php artisan key:generate

# 3. Update MySQL credentials in .env (DB_DATABASE=cargotrace, DB_USERNAME=root, DB_PASSWORD=...)
# Create the database in MySQL: CREATE DATABASE cargotrace;

# 4. Run migrations and realistic demo seeders
php artisan migrate --seed

# 5. Start the development server
php artisan serve
```

Visit `http://localhost:8000` in your browser.

### Seeded Demo Accounts
All seeded accounts use password: `password123`

| Role | Email | Capabilities |
| :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.test` | Full access: users, settings, carriers, locations, shipments, audit logs |
| **Logistics Operator** | `operator@cargotrace.test` | Create/update shipments, append tracking events, manage exceptions, carriers/locations |
| **Customer 1** | `customer1@cargotrace.test` | View own shipments, timeline, map, weather, exceptions, and notifications |
| **Customer 2** | `customer2@cargotrace.test` | Isolated second customer account for authorization testing |

---

## 5. Running Automated Tests

`phpunit.xml` is preconfigured to run isolated Feature tests against SQLite `:memory:`:

```bash
php artisan test
```

Included test suites (`tests/Feature/`):
- `AuthTest.php`: Registration, valid/invalid login (`401`), unauthenticated API protection (`401`)
- `ShipmentAuthorizationTest.php`: Validation (`422`), operator creation (`201`), customer RBAC restrictions (`403`), cross-customer isolation (`403`), Blade web rendering
- `TrackingAndStatusTransitionTest.php`: Sequential lifecycle enforcement, invalid jump rejection (`422`), terminal `DELIVERED` immutability, append-only history verification
- `EtaAndExceptionTest.php`: Deterministic delay severity (`LOW`/`MEDIUM`/`HIGH`) & configurable threshold, exception resolution workflow, external API failure handling (`Http::fake()`)
- `AdminPagesAndCrudTest.php`: End-to-end rendering of all Admin/Operator pages, role isolation (`403`), user creation, and safe deletion guards for carriers & locations

---

## 6. REST API & Postman Collection

Import [`docs/CargoTrace.postman_collection.json`](docs/CargoTrace.postman_collection.json) into Postman.

Core endpoints:
- `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user`
- `GET|POST /api/shipments`, `GET|PUT|PATCH|DELETE /api/shipments/{id}`
- `GET|POST /api/shipments/{id}/tracking`
- `GET|POST /api/shipments/{id}/exceptions`, `PATCH /api/exceptions/{id}`
- `GET|POST /api/carriers`, `GET|POST /api/locations`
- `GET /api/dashboard/metrics`, `GET /api/notifications`, `PATCH /api/notifications/{id}/read`
- `GET /api/external/geocode?q=...`, `GET /api/external/weather?lat=...&lon=...`

---

## 7. Deployment Guide (Docker / Cloud VPS)

### Option A: Docker Compose
```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

### Option B: Cloud VPS / Shared Laravel Hosting
1. Set `APP_ENV=production`, `APP_DEBUG=false`, and production `DB_*` credentials in `.env`.
2. Run `composer install --no-dev --optimize-autoloader`.
3. Run `php artisan migrate --force && php artisan config:cache && php artisan route:cache`.
4. Point Nginx/Apache document root to `public/`.

---

## 8. Known Limitations & Future Work

- **Synthetic Logistics Data:** Carrier events and coordinates are seeded/operator-entered rather than connected to live EDI/AIS vessel feeds.
- **Informational Weather Only:** Open-Meteo/OpenWeatherMap data displays current destination/waypoint conditions for situational awareness and is not used as AI/ML delay prediction.
- **Email Delivery:** Configured with `MAIL_MAILER=log` by default; configuring SMTP credentials enables real outbound email notifications.
- **Future Enhancements:** Webhook receiver for real carrier APIs, automated email/Slack alerts on threshold breach, and PDF Bill of Lading export.

---

## 9. Third-Party Attribution

- **Laravel Framework & Sanctum** (MIT License) — https://laravel.com
- **Tailwind CSS** (MIT License) — https://tailwindcss.com
- **Leaflet.js** (BSD-2-Clause License) — https://leafletjs.com
- **OpenStreetMap & Nominatim** (ODbL / Usage Policy) — https://www.openstreetmap.org
- **Open-Meteo Weather API** (CC BY 4.0) — https://open-meteo.com
- **Chart.js** (MIT License) — https://www.chartjs.org
