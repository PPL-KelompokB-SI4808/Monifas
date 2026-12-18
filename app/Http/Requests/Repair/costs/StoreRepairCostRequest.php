<?php

namespace App\Http\Requests\Repair\costs;

class StoreRepairCostRequest extends UpdateRepairCostRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return array_merge([
            'repair_id' => [
                'required',
                'exists:repairs,id',
                'unique:repair_costs,repair_id',
            ],
        ], parent::rules());
    }
}
