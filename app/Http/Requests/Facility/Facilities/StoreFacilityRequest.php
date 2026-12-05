<?php

namespace App\Http\Requests\Facility\Facilities;

use App\Enums\FacilityCondition;
use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::FacilityFacilitiesManage) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')],
            'building_id' => [
                'required', 'integer',
                Rule::exists('buildings', 'id')
                    ->where('location_id', $this->integer('location_id'))
                    ->whereNull('deleted_at'),
            ],
            'room_id' => [
                'nullable', 'integer',
                Rule::exists('rooms', 'id')->where('building_id', $this->integer('building_id')),
            ],
            'facility_category_id' => [
                'required', 'integer',
                Rule::exists('facility_categories', 'id')->whereNull('deleted_at'),
            ],
            'code' => ['required', 'string', 'max:40', Rule::unique('facilities', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'specifications' => ['nullable', 'string'],
            'condition' => ['required', Rule::enum(FacilityCondition::class)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'location_id' => 'lokasi',
            'building_id' => 'gedung',
            'room_id' => 'ruangan',
            'facility_category_id' => 'kategori fasilitas',
            'code' => 'kode fasilitas',
            'name' => 'nama fasilitas',
            'specifications' => 'spesifikasi',
            'condition' => 'kondisi',
            'is_active' => 'status aktif',
        ];
    }
}
