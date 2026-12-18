<?php

namespace App\Http\Requests\MonitoringAndAnalytic\SlaMonitoring;

use App\Http\Requests\MonitoringAndAnalytic\AbstractAnalyticsFilterRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class SlaMonitoringFilterRequest extends AbstractAnalyticsFilterRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->dateRangeRules(conditionalAfter: false), [
            'officer_id' => ['nullable', 'exists:maintenance_officers,id'],
            'priority_id' => ['nullable', 'exists:report_priorities,id'],
        ]);
    }

    /**
     * Custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'priority_id.exists' => 'Prioritas yang dipilih tidak valid.',
        ]);
    }
}
