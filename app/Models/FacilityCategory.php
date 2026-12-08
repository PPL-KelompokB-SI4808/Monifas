<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FacilityCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the facilities associated with this facility category.
     */
    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class, 'facility_category_id');
    }

    /**
     * Get maintenance officers skilled in this facility category.
     *
     * @return BelongsToMany<MaintenanceOfficer, $this>
     */
    public function maintenanceOfficers(): BelongsToMany
    {
        return $this->belongsToMany(
            MaintenanceOfficer::class,
            'maintenance_officer_skills',
            'facility_category_id',
            'maintenance_officer_id'
        )->withTimestamps();
    }

    /**
     * Get maintenance campaigns targeting this facility category.
     *
     * @return HasMany<MaintenanceCampaign, $this>
     */
    public function maintenanceCampaigns(): HasMany
    {
        return $this->hasMany(MaintenanceCampaign::class, 'facility_category_id');
    }
}
