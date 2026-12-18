<?php

namespace App\Http\Requests\MonitoringAndAnalytic\MaintenanceReport;

use App\Enums\RepairExecutionStatus;
use App\Http\Requests\MonitoringAndAnalytic\AbstractAnalyticsFilterRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class MaintenanceReportFilterRequest extends AbstractAnalyticsFilterRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(
            ['period' => ['nullable', 'string', 'in:month,quarter,year,custom']],
            $this->dateRangeRules(),
            $this->locationAndOfficerRules(),
            [
                'facility_category_id' => ['nullable', 'integer', 'exists:facility_categories,id'],
                'damage_category_id' => ['nullable', 'integer', 'exists:damage_categories,id'],
                'status' => ['nullable', 'string', Rule::enum(RepairExecutionStatus::class)],
                'search' => ['nullable', 'string', 'max:100'],
                'export' => ['nullable', 'string', 'in:csv,print'],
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
            'period.in' => 'Periode laporan harus berupa month, quarter, year, atau custom.',
            'facility_category_id.integer' => 'Kategori fasilitas harus berupa ID yang valid.',
            'facility_category_id.exists' => 'Kategori fasilitas yang dipilih tidak valid.',
            'damage_category_id.integer' => 'Kategori kerusakan harus berupa ID yang valid.',
            'damage_category_id.exists' => 'Kategori kerusakan yang dipilih tidak valid.',
            'status.Illuminate\Validation\Rules\Enum' => 'Status perbaikan yang dipilih tidak valid.',
            'search.max' => 'Kata kunci pencarian maksimal 100 karakter.',
            'export.in' => 'Format ekspor harus berupa csv atau print.',
        ]);
    }
}
