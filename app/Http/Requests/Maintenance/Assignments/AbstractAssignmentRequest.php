<?php

namespace App\Http\Requests\Maintenance\Assignments;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

abstract class AbstractAssignmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to manage maintenance assignments.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::MaintenanceAssignmentsManage) ?? false;
    }

    /**
     * Shared officer selection rule.
     *
     * @return array<string, array<int, string>>
     */
    protected function officerRules(): array
    {
        return [
            'officer_id' => ['required', 'exists:maintenance_officers,id'],
        ];
    }

    /**
     * Shared Indonesian validation messages for officer selection.
     *
     * @return array<string, string>
     */
    protected function officerMessages(string $requiredMessage = 'Petugas wajib dipilih.'): array
    {
        return [
            'officer_id.required' => $requiredMessage,
            'officer_id.exists' => 'Petugas yang dipilih tidak valid.',
        ];
    }
}
