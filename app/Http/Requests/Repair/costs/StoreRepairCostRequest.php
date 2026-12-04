<?php

namespace App\Http\Requests\Repair\costs;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreRepairCostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && $user->is_active
            && (
                $user->hasRole(UserRole::Admin)
                || $user->hasRole(UserRole::Technician)
                || $user->hasRole(UserRole::Supervisor)
            );
    }

    public function rules(): array
    {
        return [
            'repair_id' => [
                'required',
                'exists:repairs,id',
                'unique:repair_costs,repair_id',
            ],
            'material_cost' => ['nullable', 'numeric', 'gte:0'],
            'vendor_service_cost' => ['nullable', 'numeric', 'gte:0'],
            'operational_cost' => ['nullable', 'numeric', 'gte:0'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'invoice_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
