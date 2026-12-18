<?php

namespace App\Http\Requests\Maintenance\Officers;

use App\Enums\OfficerAvailability;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterOfficerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Supervisor));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'skill_id' => [
                'nullable',
                'integer',
                Rule::exists('facility_categories', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'zone_id' => [
                'nullable',
                'integer',
                Rule::exists('locations', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'availability_status' => ['nullable', Rule::enum(OfficerAvailability::class)],
        ];
    }
}
