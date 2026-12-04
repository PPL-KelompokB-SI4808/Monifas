<?php

namespace App\Models;

use Database\Factories\AreaZoneFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AreaZone extends Model
{
    /** @use HasFactory<AreaZoneFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'location_id',
        'code',
        'name',
        'description',
        'block_coordinates',
        'operating_hours_start',
        'operating_hours_end',
        'pic_name',
        'pic_contact_phone',
        'coverage_notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the location that owns the area zone.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Get the buildings in the area zone.
     *
     * @return HasMany<Building, $this>
     */
    public function buildings(): HasMany
    {
        return $this->hasMany(Building::class);
    }
}
