<?php

namespace App\Http\Requests\LocationAndCategory\Locations;

use App\Models\AreaZone;
use Illuminate\Validation\Rule;

class UpdateAreaZoneRequest extends StoreAreaZoneRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $areaZone = $this->route('area_zone');
        $areaZoneId = $areaZone instanceof AreaZone ? $areaZone->id : $areaZone;

        return array_merge(parent::rules(), [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('area_zones', 'code')->ignore($areaZoneId),
            ],
        ]);
    }
}
