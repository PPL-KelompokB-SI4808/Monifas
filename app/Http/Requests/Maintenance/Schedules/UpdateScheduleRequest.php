<?php

namespace App\Http\Requests\Maintenance\Schedules;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateScheduleRequest extends StoreScheduleRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return parent::rules();
    }
}
