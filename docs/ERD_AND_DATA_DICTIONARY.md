# CargoTrace Entity-Relationship Diagram (ERD) & Data Dictionary

## 1. Entity-Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "owns (customer_id)"
    USERS ||--o{ SHIPMENTS : "creates (created_by)"
    CARRIERS ||--o{ SHIPMENTS : "carries"
    LOCATIONS ||--o{ SHIPMENTS : "origin (origin_location_id)"
    LOCATIONS ||--o{ SHIPMENTS : "destination (destination_location_id)"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "records"
    LOCATIONS ||--o{ TRACKING_EVENTS : "occurs_at"
    USERS ||--o{ TRACKING_EVENTS : "logs"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "experiences"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reports / resolves"
    USERS ||--o{ NOTIFICATIONS : "receives"
    SHIPMENTS ||--o{ NOTIFICATIONS : "triggers"
    USERS ||--o{ AUDIT_LOGS : "performs"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role
        string company_name
        string phone
        boolean is_active
    }

    CARRIERS {
        bigint id PK
        string code UK
        string name
        string mode
        string contact_email
        string contact_phone
        boolean is_active
    }

    LOCATIONS {
        bigint id PK
        string code UK
        string name
        string city
        string country
        string type
        decimal latitude
        decimal longitude
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        bigint created_by FK
        string cargo_type
        decimal total_weight_kg
        decimal total_volume_cbm
        timestamp expected_arrival_at
        timestamp estimated_arrival_at
        timestamp actual_arrival_at
        string current_status
        boolean is_delayed
        boolean exceeds_delay_threshold
        decimal delay_hours
        string delay_severity
        text delay_reason
        timestamp deleted_at
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string sku
        string name
        int quantity
        decimal unit_weight_kg
        decimal unit_volume_cbm
        string hs_code
        boolean is_hazardous
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint location_id FK
        bigint created_by FK
        string event_type
        string location_name
        decimal latitude
        decimal longitude
        text description
        timestamp occurred_at
        boolean is_exception
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        bigint reported_by FK
        bigint resolved_by FK
        string exception_type
        string severity
        string status
        string title
        text description
        text resolution_notes
        timestamp detected_at
        timestamp resolved_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string type
        string title
        text message
        timestamp read_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
        string ip_address
        timestamp created_at
    }
```

## 2. Cardinality & Design Decisions

1. **Users to Shipments (`1:N`):** A customer user `hasMany` shipments (`customer_id`), and an operator/admin `hasMany` created shipments (`created_by`). Foreign keys use `restrictOnDelete` so historical shipping records are never orphaned.
2. **Locations to Shipments (`1:N` twice):** A location can serve as `origin_location_id` or `destination_location_id` across many shipments. Origin and destination must differ (enforced in validation and `ShipmentService`).
3. **Shipments to Tracking Events (`1:N`):** Tracking events are strictly **append-only**. Updating status adds a new `tracking_events` row while updating denormalized `current_status` and `current_location_*` fields on `shipments` for fast dashboard queries.
4. **Shipments to Shipment Items (`1:N`):** Detailed cargo manifests are normalized into `shipment_items` with `cascadeOnDelete`.
5. **Shipments to Exceptions (`1:N`):** A shipment can experience multiple independent exceptions (`CUSTOMS_HOLD`, `WEATHER_DELAY`, etc.), each tracking `detected_at`, `resolved_at`, `reported_by`, and `resolved_by`.
6. **Soft Deletes:** Applied only on `shipments` (`deleted_at`) to preserve auditability and references in `audit_logs` and `notifications`.
7. **System Settings:** Key-value table (`system_settings`) allows administrators to adjust `delay_threshold_hours` at runtime without code edits.
