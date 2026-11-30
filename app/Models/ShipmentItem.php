<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'sku',
        'name',
        'quantity',
        'unit_weight_kg',
        'unit_volume_cbm',
        'hs_code',
        'is_hazardous',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_weight_kg' => 'float',
        'unit_volume_cbm' => 'float',
        'is_hazardous' => 'boolean',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
