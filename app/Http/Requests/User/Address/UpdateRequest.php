<?php

namespace App\Http\Requests\User\Address;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Frontends often send "" for cleared optional fields; treat like null
        // so nullable rules pass (middleware also converts empties, this is explicit).
        foreach (['street_name', 'nearest_landmark', 'contact_phone'] as $field) {
            if ($this->exists($field) && blank($this->input($field))) {
                $this->merge([$field => null]);
            }
        }
    }

    public function rules(): array
    {
        // Partial PATCH is allowed; when these keys are present they must be non-empty.
        // Addresses have no governorate_id / city_id columns — area_id covers location.
        return [
            'label' => 'sometimes|required|string|max:255',
            'area_id' => 'sometimes|required|exists:areas,id',
            'street_name' => 'nullable|string|max:255',
            'nearest_landmark' => 'nullable|string|max:255',
            'building_number' => 'nullable|string|max:50',
            'floor_apartment' => 'nullable|string|max:50',
            'contact_phone' => 'nullable|string|max:20',
            'lat' => 'sometimes|required|numeric',
            'lng' => 'sometimes|required|numeric',
            'is_default' => 'nullable|boolean',
        ];
    }
}
