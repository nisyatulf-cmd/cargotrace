<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrier extends Model
{
    use HasFactory;

    public const MODES = ['SEA', 'AIR', 'LAND', 'MULTIMODAL'];

    public const MODE_LABELS = [
        'SEA' => 'Jalur Laut',
        'AIR' => 'Jalur Udara',
        'LAND' => 'Jalur Darat',
        'MULTIMODAL' => 'Jalur Multimodal',
    ];

    protected $fillable = [
        'code',
        'name',
        'mode',
        'contact_email',
        'contact_phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function modeLabel(): string
    {
        return self::MODE_LABELS[$this->mode] ?? $this->mode;
    }
}
