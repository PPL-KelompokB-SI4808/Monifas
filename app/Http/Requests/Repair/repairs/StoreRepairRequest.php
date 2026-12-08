<?php

namespace App\Http\Requests\Repair\Repairs;

use App\Enums\FacilityCondition;
use App\Enums\Permission;
use App\Enums\RepairExecutionStatus;
use App\Models\Repair;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRepairRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', Repair::class)) {
            return false;
        }

        if ($user->hasPermission(Permission::RepairRepairsViewAll)) {
            return true;
        }

        $officerId = $this->input('officer_id');

        if ($officerId !== null && $officerId !== '') {
            return (int) $officerId === (int) $user->maintenanceOfficer?->id;
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'assignment_id' => [
                'required',
                'integer',
                'exists:assignments,id',
            ],

            'report_id' => [
                'nullable',
                'integer',
                'exists:reports,id',
            ],

            'facility_id' => [
                'required',
                'integer',
                'exists:facilities,id',
            ],

            'officer_id' => [
                'required',
                'integer',
                'exists:maintenance_officers,id',
            ],

            'started_at' => [
                'required',
                'date',
            ],

            'ended_at' => [
                'nullable',
                'date',
                'after_or_equal:started_at',
            ],

            'technical_action' => [
                'required',
                'string',
            ],

            'repair_result' => [
                'nullable',
                'string',
            ],

            'resulting_facility_condition' => [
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
