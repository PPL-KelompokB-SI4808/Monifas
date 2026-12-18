<?php

namespace App\Http\Requests\Reporting\Reports;

use App\Enums\ReportStatus;
use App\Models\Report;

class UpdateReportRequest extends StoreReportRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Hanya diizinkan jika laporan masih berstatus Pending dan user berhak mengubahnya.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        /** @var Report|null $report */
        $report = $this->route('report');

        if (! $report instanceof Report || $report->status !== ReportStatus::Pending) {
            return false;
        }

        return $user->can('update', $report);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules();
    }
}
