<?php

namespace App\Http\Requests\Repair\materials;

use App\Models\RepairMaterial;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRepairMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $material = $this->route('material');

        if (! $material instanceof RepairMaterial) {
            $material = is_numeric($material) ? RepairMaterial::find($material) : null;
        }

        return $user !== null && $material instanceof RepairMaterial && $user->can('update', $material);
    }

    public function rules(): array
    {
        return [
            'material_name' => ['required', 'string', 'max:150'],
            'material_type' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:30'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_price' => ['nullable', 'numeric', 'gte:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
