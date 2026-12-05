<?php

namespace App\Http\Requests\Facility\Facilities;

use Illuminate\Validation\Rule;

class UpdateFacilityRequest extends StoreFacilityRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => ['required', 'string', 'max:40', Rule::unique('facilities', 'code')->ignore($this->route('facility'))],
        ];
    }
}
