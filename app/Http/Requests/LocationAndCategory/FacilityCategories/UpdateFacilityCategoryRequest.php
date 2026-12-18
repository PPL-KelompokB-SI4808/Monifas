<?php

namespace App\Http\Requests\LocationAndCategory\FacilityCategories;

use App\Models\FacilityCategory;
use Illuminate\Validation\Rule;

class UpdateFacilityCategoryRequest extends StoreFacilityCategoryRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $category = $this->route('facility_category') ?? $this->route('category');
        $categoryId = $category instanceof FacilityCategory ? $category->id : $category;

        return array_merge(parent::rules(), [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('facility_categories', 'code')->ignore($categoryId),
            ],
        ]);
    }
}
