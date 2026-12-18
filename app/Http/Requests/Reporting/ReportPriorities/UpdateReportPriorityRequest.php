<?php

namespace App\Http\Requests\Reporting\ReportPriorities;

use App\Enums\PriorityLevel;
use App\Models\ReportPriority;
use Illuminate\Validation\Rule;

class UpdateReportPriorityRequest extends StoreReportPriorityRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $priority = $this->route('report_priority') ?? $this->route('priority');
        $priorityId = $priority instanceof ReportPriority ? $priority->id : $priority;

        return array_merge(parent::rules(), [
            'level' => [
                'required',
                'string',
                Rule::enum(PriorityLevel::class),
                Rule::unique('report_priorities', 'level')->ignore($priorityId),
            ],
        ]);
    }
}
