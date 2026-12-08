<?php

namespace App\Http\Requests\Repair\Repairs;

use App\Enums\FacilityCondition;
use App\Enums\RepairExecutionStatus;
use App\Models\Repair;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRepairRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $repair = $this->route('repair');

        if (! $repair instanceof Repair) {
            $repair = is_numeric($repair) ? Repair::find($repair) : null;
        }

        return $user !== null && $repair instanceof Repair && $user->can('update', $repair);
    }

    public function rules(): array
    {
        return [
            'report_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:reports,id',
            ],

            'started_at' => [
                'sometimes',
                'required',
                'date',
            ],

            'ended_at' => [
                'sometimes',
                'nullable',
                'date',
                'after_or_equal:started_at',
            ],

            'technical_action' => [
                'sometimes',
                'required',
                'string',
            ],

            'repair_result' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'resulting_facility_condition' => [
                'sometimes',
                'required',
                Rule::enum(FacilityCondition::class),
            ],

            'status' => [
                'sometimes',
                Rule::enum(RepairExecutionStatus::class),
            ],
        ];
    }
}
