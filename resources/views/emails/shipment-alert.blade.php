<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.5;">
    <h2 style="color: #0284c7;">CargoTrace Shipment Alert</h2>
    <h3>{{ $alertTitle }}</h3>
    <p>{{ $alertMessage }}</p>
    @if($shipment)
        <p>
            <strong>Shipment:</strong> {{ $shipment->shipment_number }}<br>
            <strong>Status:</strong> {{ $shipment->current_status }}<br>
            <strong>Current Location:</strong> {{ $shipment->current_location_name ?? 'N/A' }}
        </p>
    @endif
    <hr>
    <p style="font-size: 12px; color: #64748b;">CargoTrace Global Shipment Visibility Platform</p>
</body>
</html>
