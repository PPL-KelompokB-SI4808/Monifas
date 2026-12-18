<?php

namespace App\Http\Requests\Supporting\Campaigns;

class UpdateCampaignRequest extends StoreCampaignRequest
{
    /**
     * Validation rules for updating a campaign.
     * All fields are optional but validated if present.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return array_map(
            static fn (array $fieldRules): array => ['sometimes', ...$fieldRules],
            parent::rules(),
        );
    }
}
