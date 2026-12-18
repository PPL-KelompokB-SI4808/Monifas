<?php

namespace App\Http\Requests\MonitoringAndAnalytic\Dashboard;

use App\Enums\ReportStatus;
use App\Http\Requests\MonitoringAndAnalytic\AbstractAnalyticsFilterRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class DashboardFilterRequest extends AbstractAnalyticsFilterRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(
            $this->dateRangeRules(),
            $this->locationAndOfficerRules(),
            [
                'status' => ['nullable', 'string', Rule::enum(ReportStatus::class)],
            ],
        );
    }

    /**
     * Custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'status.string' => 'Status laporan harus berupa teks.',
            'status.Illuminate\Validation\Rules\Enum' => 'Status laporan yang dipilih tidak valid.',
        ]);
    }
}
