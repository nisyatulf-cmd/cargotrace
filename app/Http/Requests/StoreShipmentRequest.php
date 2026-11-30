<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->items)) {
            $filtered = array_values(array_filter(
                $this->items,
                static fn ($item): bool => is_array($item)
                    && (trim((string) ($item['name'] ?? '')) !== '' || trim((string) ($item['sku'] ?? '')) !== '')
            ));

            $this->merge([
                'items' => empty($filtered) ? null : $filtered,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'shipment_number' => ['nullable', 'string', 'max:50', 'unique:shipments,shipment_number'],
            'customer_id' => ['required', 'integer', 'exists:users,id'],
            'carrier_id' => ['required', 'integer', 'exists:carriers,id'],
            'origin_location_id' => ['required', 'integer', 'exists:locations,id'],
            'destination_location_id' => ['required', 'integer', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'total_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'total_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'expected_departure_at' => ['nullable', 'date'],
            'expected_arrival_at' => ['required', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
            'items' => ['nullable', 'array'],
            'items.*.sku' => ['nullable', 'string', 'max:60'],
            'items.*.name' => ['required_with:items', 'string', 'max:150'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.unit_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'items.*.hs_code' => ['nullable', 'string', 'max:30'],
            'items.*.is_hazardous' => ['nullable', 'boolean'],
        ];
    }
}
