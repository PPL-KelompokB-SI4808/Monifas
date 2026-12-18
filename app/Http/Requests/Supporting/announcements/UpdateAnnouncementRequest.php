<?php

namespace App\Http\Requests\Supporting\Announcements;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateAnnouncementRequest extends StoreAnnouncementRequest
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
