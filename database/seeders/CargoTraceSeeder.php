<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CargoTraceSeeder extends Seeder
{
    public function run(): void
    {
        $etaService = app(EtaService::class);

        // 1. Group Scenario System Settings
        SystemSetting::setValue('delay_threshold_hours', '12', 'Group A deterministic delay alert threshold in hours');
        SystemSetting::setValue('scenario_name', 'Group A - Southeast Asia to Europe', 'Active group scenario');
        SystemSetting::setValue('primary_kpi', 'On-Time Delivery Rate', 'Primary KPI focus');

        // 2. Demo Accounts (Password: password123)
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@cargotrace.test'],
            [
                'name' => 'Nisyatul Febrina (Admin)',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN,
                'company_name' => 'CargoTrace HQ',
                'phone' => '+62-21-555-0100',
                'is_active' => true,
            ]
        );

        $operator = User::query()->updateOrCreate(
            ['email' => 'operator@cargotrace.test'],
            [
                'name' => 'Nisyatul Febrina (Operator)',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_OPERATOR,
                'company_name' => 'CargoTrace Operations',
                'phone' => '+62-21-555-0101',
                'is_active' => true,
            ]
        );

        $customer1 = User::query()->updateOrCreate(
            ['email' => 'customer1@cargotrace.test'],
            [
                'name' => 'Nisyatul Febrina (Customer)',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Nusantara Electronics Export',
                'phone' => '+62-21-555-0201',
                'is_active' => true,
            ]
        );

        $customer2 = User::query()->updateOrCreate(
            ['email' => 'customer2@cargotrace.test'],
            [
                'name' => 'Daniel Tan',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Pacific Apparel Group',
                'phone' => '+65-6555-0302',
                'is_active' => true,
            ]
        );

        // 3. Carriers
        $maersk = Carrier::query()->updateOrCreate(['code' => 'MAEU'], [
            'name' => 'Maersk Line',
            'mode' => 'SEA',
            'contact_email' => 'ops@maersk-demo.test',
            'contact_phone' => '+45-3363-3363',
            'is_active' => true,
        ]);

        $sqCargo = Carrier::query()->updateOrCreate(['code' => 'SQC'], [
            'name' => 'Singapore Airlines Cargo',
            'mode' => 'AIR',
            'contact_email' => 'cargo@sq-demo.test',
            'contact_phone' => '+65-6542-3333',
            'is_active' => true,
        ]);

        $dhl = Carrier::query()->updateOrCreate(['code' => 'DHLGF'], [
            'name' => 'DHL Global Forwarding',
            'mode' => 'MULTIMODAL',
            'contact_email' => 'support@dhl-demo.test',
            'contact_phone' => '+49-228-1820',
            'is_active' => true,
        ]);

        $msc = Carrier::query()->updateOrCreate(['code' => 'MSCU'], [
            'name' => 'MSC Mediterranean Shipping',
            'mode' => 'SEA',
            'contact_email' => 'ops@msc-demo.test',
            'contact_phone' => '+41-22-703-8888',
            'is_active' => true,
        ]);

        $landCarrier = Carrier::query()->updateOrCreate(['code' => 'NUSA-TRUCK'], [
            'name' => 'Nusantara Land Express',
            'mode' => 'LAND',
            'contact_email' => 'dispatch@nusalogistics-demo.test',
            'contact_phone' => '+62-21-555-0888',
            'is_active' => true,
        ]);

        // 4. Global Locations (Real coordinates)
        $jkt = Location::query()->updateOrCreate(['code' => 'IDJKT'], [
            'name' => 'Port of Tanjung Priok',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1025000,
            'longitude' => 106.8835000,
        ]);

        $sin = Location::query()->updateOrCreate(['code' => 'SGSIN'], [
            'name' => 'Port of Singapore (PSA)',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'type' => 'PORT',
            'latitude' => 1.2644000,
            'longitude' => 103.8220000,
        ]);

        $rtm = Location::query()->updateOrCreate(['code' => 'NLRTM'], [
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'type' => 'PORT',
            'latitude' => 51.9244000,
            'longitude' => 4.4777000,
        ]);

        $ham = Location::query()->updateOrCreate(['code' => 'DEHAM'], [
            'name' => 'Port of Hamburg',
            'city' => 'Hamburg',
            'country' => 'Germany',
            'type' => 'PORT',
            'latitude' => 53.5461000,
            'longitude' => 9.9661000,
        ]);

        $sha = Location::query()->updateOrCreate(['code' => 'CNSHA'], [
            'name' => 'Shanghai Pudong Cargo Hub',
            'city' => 'Shanghai',
            'country' => 'China',
            'type' => 'AIRPORT',
            'latitude' => 31.1443000,
            'longitude' => 121.8083000,
        ]);

        $syd = Location::query()->updateOrCreate(['code' => 'AUSYD'], [
            'name' => 'Port Botany Sydney',
            'city' => 'Sydney',
            'country' => 'Australia',
            'type' => 'PORT',
            'latitude' => -33.9722000,
            'longitude' => 151.2167000,
        ]);

        $dxb = Location::query()->updateOrCreate(['code' => 'AEDXB'], [
            'name' => 'Jebel Ali Logistics Hub',
            'city' => 'Dubai',
            'country' => 'UAE',
            'type' => 'HUB',
            'latitude' => 24.9857000,
            'longitude' => 55.0273000,
        ]);

        // 5. Realistic Shipments across lifecycle & delay states
        $now = now();

        // Shipment 1: IN_TRANSIT with HIGH delay (32h) + OPEN Customs Hold
        $s1 = Shipment::query()->updateOrCreate(['shipment_number' => 'CT-2026-1001'], [
            'customer_id' => $customer1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $jkt->id,
            'destination_location_id' => $rtm->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Semiconductor Modules',
            'description' => 'Temperature-controlled electronics export to Rotterdam DC.',
            'total_weight_kg' => 14500.00,
            'total_volume_cbm' => 28.500,
            'expected_departure_at' => $now->copy()->subDays(10),
            'expected_arrival_at' => $now->copy()->addDays(4),
            'estimated_arrival_at' => $now->copy()->addDays(4)->addHours(32),
            'actual_departure_at' => $now->copy()->subDays(10),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'current_location_name' => $dxb->name . ', ' . $dxb->city,
            'current_latitude' => $dxb->latitude,
            'current_longitude' => $dxb->longitude,
        ]);
        $etaService->recalculateAndSave($s1);

        if ($s1->items()->count() === 0) {
            ShipmentItem::query()->create([
                'shipment_id' => $s1->id,
                'sku' => 'SEMI-8801',
                'name' => 'Industrial Power Controllers',
                'quantity' => 240,
                'unit_weight_kg' => 60.00,
                'unit_volume_cbm' => 0.118,
                'hs_code' => '8542.31',
            ]);
        }

        if ($s1->trackingEvents()->count() === 0) {
            TrackingEvent::query()->insert([
                [
                    'shipment_id' => $s1->id, 'location_id' => $jkt->id, 'created_by' => $operator->id,
                    'event_type' => Shipment::STATUS_CREATED, 'location_name' => 'Port of Tanjung Priok, Jakarta',
                    'latitude' => $jkt->latitude, 'longitude' => $jkt->longitude,
                    'description' => 'Shipment order registered.', 'occurred_at' => $now->copy()->subDays(12), 'is_exception' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'shipment_id' => $s1->id, 'location_id' => $jkt->id, 'created_by' => $operator->id,
                    'event_type' => Shipment::STATUS_BOOKED, 'location_name' => 'Port of Tanjung Priok, Jakarta',
                    'latitude' => $jkt->latitude, 'longitude' => $jkt->longitude,
                    'description' => 'Vessel slot confirmed on MV Maersk Nusantara.', 'occurred_at' => $now->copy()->subDays(11), 'is_exception' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'shipment_id' => $s1->id, 'location_id' => $jkt->id, 'created_by' => $operator->id,
                    'event_type' => Shipment::STATUS_PICKED_UP, 'location_name' => 'Port of Tanjung Priok, Jakarta',
                    'latitude' => $jkt->latitude, 'longitude' => $jkt->longitude,
                    'description' => 'Container loaded onto vessel.', 'occurred_at' => $now->copy()->subDays(10), 'is_exception' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'shipment_id' => $s1->id, 'location_id' => $sin->id, 'created_by' => $operator->id,
                    'event_type' => Shipment::STATUS_IN_TRANSIT, 'location_name' => 'Port of Singapore (PSA), Singapore',
                    'latitude' => $sin->latitude, 'longitude' => $sin->longitude,
                    'description' => 'Transshipment completed at Singapore hub.', 'occurred_at' => $now->copy()->subDays(8), 'is_exception' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'shipment_id' => $s1->id, 'location_id' => $dxb->id, 'created_by' => $operator->id,
                    'event_type' => Shipment::STATUS_IN_TRANSIT, 'location_name' => 'Jebel Ali Logistics Hub, Dubai',
                    'latitude' => $dxb->latitude, 'longitude' => $dxb->longitude,
                    'description' => 'Arrived at Jebel Ali transshipment terminal; awaiting customs clearance.', 'occurred_at' => $now->copy()->subDays(2), 'is_exception' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ],
            ]);
        }

        if ($s1->exceptions()->count() === 0) {
            ShipmentException::query()->create([
                'shipment_id' => $s1->id,
                'reported_by' => $operator->id,
                'exception_type' => 'CUSTOMS_HOLD',
                'severity' => 'HIGH',
                'status' => ShipmentException::STATUS_OPEN,
                'title' => 'Secondary Customs Inspection at Jebel Ali',
                'description' => 'Random customs verification requested on HS 8542.31 commercial invoice.',
                'detected_at' => $now->copy()->subHours(20),
            ]);
        }

        // Shipment 2: IN_TRANSIT On-Time (Singapore -> Hamburg)
        $s2 = Shipment::query()->updateOrCreate(['shipment_number' => 'CT-2026-1002'], [
            'customer_id' => $customer1->id,
            'carrier_id' => $sqCargo->id,
            'origin_location_id' => $sin->id,
            'destination_location_id' => $ham->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Medical Diagnostics Equipment',
            'description' => 'Priority air freight medical consignment.',
            'total_weight_kg' => 2400.00,
            'total_volume_cbm' => 9.200,
            'expected_departure_at' => $now->copy()->subDays(2),
            'expected_arrival_at' => $now->copy()->addDays(2),
            'estimated_arrival_at' => $now->copy()->addDays(2)->subHours(3),
            'actual_departure_at' => $now->copy()->subDays(2),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'current_location_name' => $dxb->name . ', ' . $dxb->city,
            'current_latitude' => $dxb->latitude,
            'current_longitude' => $dxb->longitude,
        ]);
        $etaService->recalculateAndSave($s2);

        // Shipment 3: DELIVERED On-Time (Jakarta -> Singapore)
        $s3 = Shipment::query()->updateOrCreate(['shipment_number' => 'CT-2026-1003'], [
            'customer_id' => $customer1->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $jkt->id,
            'destination_location_id' => $sin->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Automotive Spare Parts',
            'total_weight_kg' => 5200.00,
            'total_volume_cbm' => 14.000,
            'expected_departure_at' => $now->copy()->subDays(9),
            'expected_arrival_at' => $now->copy()->subDays(5),
            'estimated_arrival_at' => $now->copy()->subDays(5),
            'actual_departure_at' => $now->copy()->subDays(9),
            'actual_arrival_at' => $now->copy()->subDays(5)->subHours(2),
            'current_status' => Shipment::STATUS_DELIVERED,
            'current_location_name' => $sin->name . ', ' . $sin->city,
            'current_latitude' => $sin->latitude,
            'current_longitude' => $sin->longitude,
        ]);
        $etaService->recalculateAndSave($s3);

        // Shipment 4: Customer 2 - MEDIUM delay (16h) + INVESTIGATING Port Congestion
        $s4 = Shipment::query()->updateOrCreate(['shipment_number' => 'CT-2026-1004'], [
            'customer_id' => $customer2->id,
            'carrier_id' => $msc->id,
            'origin_location_id' => $sha->id,
            'destination_location_id' => $rtm->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Retail Apparel Containers',
            'total_weight_kg' => 18200.00,
            'total_volume_cbm' => 42.000,
            'expected_departure_at' => $now->copy()->subDays(14),
            'expected_arrival_at' => $now->copy()->addDays(3),
            'estimated_arrival_at' => $now->copy()->addDays(3)->addHours(16),
            'actual_departure_at' => $now->copy()->subDays(14),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'current_location_name' => $sin->name . ', ' . $sin->city,
            'current_latitude' => $sin->latitude,
            'current_longitude' => $sin->longitude,
        ]);
        $etaService->recalculateAndSave($s4);

        if ($s4->exceptions()->count() === 0) {
            ShipmentException::query()->create([
                'shipment_id' => $s4->id,
                'reported_by' => $operator->id,
                'exception_type' => 'PORT_CONGESTION',
                'severity' => 'MEDIUM',
                'status' => ShipmentException::STATUS_INVESTIGATING,
                'title' => 'Berth Congestion at Singapore Feeder Terminal',
                'description' => 'Feeder berth queue delayed vessel departure by 16 hours.',
                'detected_at' => $now->copy()->subHours(12),
            ]);
        }

        // Shipment 5: DELIVERED with LOW delay (4h) + RESOLVED Weather Delay
        $s5 = Shipment::query()->updateOrCreate(['shipment_number' => 'CT-2026-1005'], [
            'customer_id' => $customer2->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $jkt->id,
            'destination_location_id' => $syd->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Processed Coffee & Cocoa',
            'total_weight_kg' => 11000.00,
            'total_volume_cbm' => 22.000,
            'expected_departure_at' => $now->copy()->subDays(15),
            'expected_arrival_at' => $now->copy()->subDays(3),
            'estimated_arrival_at' => $now->copy()->subDays(3)->addHours(4),
            'actual_departure_at' => $now->copy()->subDays(15),
            'actual_arrival_at' => $now->copy()->subDays(3)->addHours(4),
            'current_status' => Shipment::STATUS_DELIVERED,
            'current_location_name' => $syd->name . ', ' . $syd->city,
            'current_latitude' => $syd->latitude,
            'current_longitude' => $syd->longitude,
        ]);
        $etaService->recalculateAndSave($s5);

        if ($s5->exceptions()->count() === 0) {
            ShipmentException::query()->create([
                'shipment_id' => $s5->id,
                'reported_by' => $operator->id,
                'resolved_by' => $admin->id,
                'exception_type' => 'WEATHER_DELAY',
                'severity' => 'LOW',
                'status' => ShipmentException::STATUS_RESOLVED,
                'title' => 'Minor Swell Delay in Timor Sea',
                'description' => 'Vessel reduced speed for 4 hours due to rough seas.',
                'resolution_notes' => 'Vessel resumed normal cruising speed and completed discharge at Port Botany.',
                'detected_at' => $now->copy()->subDays(5),
                'resolved_at' => $now->copy()->subDays(3),
            ]);
        }

        // Shipment 6: BOOKED (ready for pickup)
        $s6 = Shipment::query()->updateOrCreate(['shipment_number' => 'CT-2026-1006'], [
            'customer_id' => $customer1->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $jkt->id,
            'destination_location_id' => $ham->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Precision Lab Instruments',
            'total_weight_kg' => 850.00,
            'total_volume_cbm' => 3.500,
            'expected_departure_at' => $now->copy()->addDay(),
            'expected_arrival_at' => $now->copy()->addDays(12),
            'estimated_arrival_at' => $now->copy()->addDays(12),
            'current_status' => Shipment::STATUS_BOOKED,
            'current_location_name' => $jkt->name . ', ' . $jkt->city,
            'current_latitude' => $jkt->latitude,
            'current_longitude' => $jkt->longitude,
        ]);
        $etaService->recalculateAndSave($s6);

        // Notifications & Audit logs
        if (Notification::query()->count() === 0) {
            Notification::query()->create([
                'user_id' => $customer1->id,
                'shipment_id' => $s1->id,
                'type' => 'SHIPMENT_EXCEPTION',
                'title' => 'Kendala Bea Cukai pada CT-2026-1001',
                'message' => 'Pemeriksaan bea cukai sekunder di Jebel Ali Logistics Hub. Estimasi terlambat: +32 jam.',
            ]);
            Notification::query()->create([
                'user_id' => $customer1->id,
                'shipment_id' => $s3->id,
                'type' => 'TRACKING_UPDATED',
                'title' => 'Pengiriman CT-2026-1003 Telah Tiba',
                'message' => 'Pengiriman Anda telah tiba tepat waktu di Port of Singapore (PSA).',
                'read_at' => $now->copy()->subDays(4),
            ]);
            Notification::query()->create([
                'user_id' => $admin->id,
                'shipment_id' => $s1->id,
                'type' => 'SHIPMENT_EXCEPTION',
                'title' => 'Kendala Aktif: CT-2026-1001 (CUSTOMS_HOLD)',
                'message' => 'Pemeriksaan bea cukai di Jebel Ali Logistics Hub melewati batas toleransi keterlambatan.',
            ]);
            Notification::query()->create([
                'user_id' => $operator->id,
                'shipment_id' => $s4->id,
                'type' => 'SHIPMENT_EXCEPTION',
                'title' => 'Pantau Kendala: CT-2026-1004 (PORT_CONGESTION)',
                'message' => 'Antrean dermaga di Singapore Feeder Terminal menyebabkan estimasi terlambat +16 jam.',
            ]);
        }

        if (AuditLog::query()->count() === 0) {
            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'SEED_INITIALIZED',
                'entity_type' => SystemSetting::class,
                'entity_id' => 1,
                'new_values' => ['delay_threshold_hours' => 12, 'scenario' => 'Group A'],
                'created_at' => $now,
            ]);
        }
    }
}
