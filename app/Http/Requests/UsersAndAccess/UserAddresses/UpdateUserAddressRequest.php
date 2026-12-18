<?php

namespace App\Http\Requests\UsersAndAccess\UserAddresses;

use App\Models\UserAddress;

class UpdateUserAddressRequest extends StoreUserAddressRequest
{
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        /** @var UserAddress|null $userAddress */
        $userAddress = $this->route('user_address');

        if (! $this->has('user_id') && $userAddress instanceof UserAddress) {
            $this->merge([
                'user_id' => $userAddress->user_id,
            ]);
        } elseif (! $this->has('user_id') && $this->user() !== null) {
            $this->merge([
                'user_id' => $this->user()->id,
            ]);
        }

        parent::prepareForValidation();
    }
}
