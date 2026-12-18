<?php

namespace App\Http\Requests\Facility\Rooms;

use App\Models\Room;

class UpdateRoomRequest extends StoreRoomRequest
{
    public function rules(): array
    {
        $roomId = $this->route('room') instanceof Room
            ? $this->route('room')->id
            : $this->route('room');

        return array_merge(parent::rules(), [
            'code' => ['required', 'string', 'max:30', 'unique:rooms,code,'.$roomId],
        ]);
    }
}
