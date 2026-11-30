# CargoTrace System Architecture

## 1. Layered Application Architecture

CargoTrace separates HTTP transport concerns (Controllers, FormRequests, Middleware, Policies) from domain business logic (Services) and persistence (Eloquent Models).

```mermaid
flowchart LR
    Browser["Browser (Blade + Tailwind + Leaflet + Chart.js)"] --> Routes["Web / API Routes + Sanctum + RoleMiddleware"]
    Postman["REST API Clients / Postman"] --> Routes
    Routes --> Requests["FormRequest Validation & Policies"]
    Requests --> Controllers["Thin Web & API Controllers"]
    Controllers --> Services["Service Layer: ShipmentService, TrackingService, EtaService, ExceptionService, DashboardService, AuditService, NotificationService"]
    Services --> Models["Eloquent Models & DB Transactions"]
    Models --> MySQL[("MySQL 8+ / SQLite Test DB")]
    Services --> External["ExternalApiService (Laravel HTTP Client)"]
    External --> Nominatim["OpenStreetMap Nominatim (Geocoding)"]
    External --> Weather["Open-Meteo / OpenWeatherMap (Weather)"]
```

## 2. Shipment Lifecycle State Machine

```mermaid
stateDiagram-v2
    [*] --> CREATED
    CREATED --> BOOKED
    CREATED --> CANCELLED
    BOOKED --> PICKED_UP
    BOOKED --> CANCELLED
    PICKED_UP --> IN_TRANSIT
    PICKED_UP --> CANCELLED
    IN_TRANSIT --> IN_TRANSIT : Waypoint update
    IN_TRANSIT --> OUT_FOR_DELIVERY
    IN_TRANSIT --> DELIVERED
    OUT_FOR_DELIVERY --> DELIVERED
    DELIVERED --> [*]
    CANCELLED --> [*]
```

## 3. Security & Authorization Controls

- **Authentication:** Session cookies (Web) and Laravel Sanctum Bearer tokens (REST API).
- **Role-Based Access Control:** `RoleMiddleware` (`role:admin,operator`, `role:admin`) enforces route-level roles on the server.
- **Resource Ownership Policies:** `ShipmentPolicy` and `ShipmentExceptionPolicy` verify that `customer` users can only access shipments where `shipment.customer_id === user.id`.
- **Mass Assignment & Input Validation:** All models define explicit `$fillable` allowlists, and all mutations use dedicated `FormRequest` classes.
- **Error Confidentiality:** `app/Exceptions/Handler.php` returns standardized JSON responses (`401`, `403`, `404`, `422`, `500`) on `/api/*` and suppresses internal stack traces when `APP_DEBUG=false`.
