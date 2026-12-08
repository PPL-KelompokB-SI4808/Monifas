<?php

namespace App\Http\Requests\Facility\Rooms;

use App\Enums\Permission;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::FacilityRoomsManage) ?? false;
    }

    public function rules(): array
    {
        $roomId = $this->route('room') instanceof Room
            ? $this->route('room')->id
            : $this->route('room');

        return [
            'building_id' => ['required', 'exists:buildings,id'],
            'code' => ['required', 'string', 'max:30', 'unique:rooms,code,'.$roomId],
            'name' => ['required', 'string', 'max:150'],
            'floor' => ['required', 'integer', 'min:1'],
            'function_type' => ['required', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'building_id.required' => 'Gedung wajib dipilih.',
            'building_id.exists' => 'Gedung yang dipilih tidak valid.',
            'code.required' => 'Kode ruangan wajib diisi.',
            'code.unique' => 'Kode ruangan sudah digunakan.',
            'name.required' => 'Nama ruangan wajib diisi.',
            'floor.required' => 'Nomor lantai wajib diisi.',
            'floor.min' => 'Nomor lantai minimal 1.',
            'function_type.required' => 'Jenis fungsi ruangan wajib diisi.',
            'capacity.min' => 'Kapasitas minimal 1 orang.',
        ];
    }
}
