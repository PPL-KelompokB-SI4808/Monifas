<?php

namespace App\Http\Requests\Reporting\Reports;

use App\DTOs\Reporting\ReportData;
use App\Enums\Permission;

class StoreReportRequest extends AbstractReportFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ReportingReportsCreate) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge($this->baseReportRules(), [
            'priority_id' => ['required', 'integer', 'exists:report_priorities,id'],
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
            'priority_id.required' => 'Prioritas laporan wajib dipilih.',
            'priority_id.exists' => 'Prioritas yang dipilih tidak valid.',
        ]);
    }

    /**
     * Convert validated request to DTO.
     * Ticket number di-generate oleh service, bukan di sini.
     */
    public function toDto(): ReportData
    {
        return ReportData::fromRequest($this);
    }
}
