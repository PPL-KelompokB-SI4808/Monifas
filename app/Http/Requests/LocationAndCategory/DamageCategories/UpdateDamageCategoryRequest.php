<?php

namespace App\Http\Requests\LocationAndCategory\DamageCategories;

use App\Models\DamageCategory;
use Illuminate\Validation\Rule;

class UpdateDamageCategoryRequest extends StoreDamageCategoryRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $category = $this->route('damage_category') ?? $this->route('category');
        $categoryId = $category instanceof DamageCategory ? $category->id : $category;

        return array_merge(parent::rules(), [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('damage_categories', 'code')->ignore($categoryId),
            ],
        ]);
    }
}
