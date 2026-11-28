<?php

namespace App\Services\User;

use App\Http\Resources\Address\OneResource;
use App\Http\Resources\User\City\CityResource;
use App\Models\City;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\BaseService;

class AddressService extends BaseService
{
    public function __construct(UserAddress $model)
    {
        $this->model = $model;
        $this->collection = OneResource::class;
        $this->resource = OneResource::class;
        $this->pagination = false;
    }

    public function getAll($filters = [], $config = [])
    {
        /** @var User */
        $user = auth('user')->user();
        // $user = User::findOrFail(2);
        $filters['user_id'] = $user->id;
        return parent::getAll($filters, $config);
    }


    public function create($data)
    {
        /** @var User $user */
        $user = auth('user')->user();
        // $user = User::findOrFail(1);

        // Attach address to authenticated user
        $data['user_id'] = $user->id;

        $data = $this->normalizeOptionalAddressFields($data);

        // Contact phone is optional: the user already registered with a phone,
        // so fall back to it instead of making them type it again. It stays
        // overridable for deliveries to someone else (e.g. gifts).
        if (blank($data['contact_phone'] ?? null)) {
            $data['contact_phone'] = $user->phone;
        }

        // If this address is default, unset previous defaults
        if (isset($data['is_default']) && $data['is_default'] === true) {
            $user->addresses()->update(['is_default' => false]);
        }

        return parent::create($data);
    }


    public function update($id, $data)
    {
        /** @var User $user */
        $user = auth('user')->user();
        // $user = User::findOrFail(2);

        $address = $user->addresses()->findOrFail($id);

        $data = $this->normalizeOptionalAddressFields($data);

        // Missing contact_phone on PATCH keeps the stored value. Empty/null
        // from the form falls back to the address phone, then the account phone.
        if (array_key_exists('contact_phone', $data) && blank($data['contact_phone'])) {
            $data['contact_phone'] = $address->contact_phone ?: $user->phone;
        }

        // If this address is set as default, unset others
        if (isset($data['is_default']) && $data['is_default'] === true) {
            $user->addresses()
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);
        }

        $address->update($data);

        return new $this->resource($address);
    }

    public function delete($id): bool
    {
        /** @var User $user */
        $user = auth('user')->user();

        $address = $user->addresses()->findOrFail($id);

        if ($address->is_default) {
            abort(422, __('custom.addresses.default_address'));
        }

        $address->delete();

        return true;
    }

    /**
     * Persist cleared optional text fields as null instead of "".
     */
    private function normalizeOptionalAddressFields(array $data): array
    {
        foreach (['street_name', 'nearest_landmark', 'contact_phone'] as $field) {
            if (array_key_exists($field, $data) && blank($data[$field])) {
                $data[$field] = null;
            }
        }

        return $data;
    }
}
