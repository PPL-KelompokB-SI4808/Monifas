<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairCost extends Model
{
    protected $fillable = [
        'repair_id',
        'material_cost',
        'vendor_service_cost',
        'operational_cost',
        'total_cost',
        'vendor_name',
        'invoice_reference',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'material_cost' => 'decimal:2',
            'vendor_service_cost' => 'decimal:2',
            'operational_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
