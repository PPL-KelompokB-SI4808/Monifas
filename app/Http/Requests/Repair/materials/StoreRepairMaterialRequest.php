<?php

namespace App\Http\Requests\Repair\materials;

use App\Enums\Permission;
use App\Models\Repair;
use App\Models\RepairMaterial;
use Illuminate\Foundation\Http\FormRequest;

class StoreRepairMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->hasPermission(Permission::RepairMaterialsManage)) {
            return false;
        }

        if ($user->hasPermission(Permission::RepairRepairsViewAll)) {
            return true;
        }

        $repairId = $this->input('repair_id');
        $repair = is_numeric($repairId) ? Repair::find((int) $repairId) : null;

        if (! $repair instanceof Repair) {
            return true;
        }

        return $user->can('create', [RepairMaterial::class, $repair]);
    }

    public function rules(): array
    {
        return [
            'repair_id' => ['required', 'exists:repairs,id'],

            'materials' => ['required', 'array', 'min:1'],

            'materials.*.material_name' => [
                'required',
                'string',
                'max:150',
            ],

            'materials.*.material_type' => [
                'required',
                'string',
                'max:100',
            ],

            'materials.*.unit' => [
                'required',
                'string',
                'max:30',
            ],

            'materials.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'materials.*.unit_price' => [
                'nullable',
                'numeric',
                'gte:0',
            ],

            'materials.*.notes' => [
                'nullable',
                'string',
            ],
        ];
    }
}
