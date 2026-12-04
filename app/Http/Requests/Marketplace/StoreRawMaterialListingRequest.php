<?php

namespace App\Http\Requests\Marketplace;

use App\Enums\MaterialType;
use App\Http\Requests\Recycling\StoreProcessingRecordRequest;
use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Developer 3. */
class StoreRawMaterialListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createRawMaterial', Listing::class);
    }

    public function rules(): array
    {
        return [
            // 'lot': one of the seller's lots. 'own': material the seller already had (not from Reloop).
            'source' => ['nullable', Rule::in(['lot', 'own'])],
            'material_lot_id' => ['exclude_if:source,own', 'required', 'integer', 'exists:material_lots,id'],
            'own_material_type' => ['exclude_unless:source,own', 'required', Rule::enum(MaterialType::class)],
            'own_form' => ['exclude_unless:source,own', 'nullable', Rule::in(StoreProcessingRecordRequest::FORMS)],
            'own_quantity' => ['exclude_unless:source,own', 'required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,3'],
            'own_source_note' => ['exclude_unless:source,own', 'nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'gt:0', 'max:9999999', 'decimal:0,2'],
            'location' => ['nullable', 'string', 'max:100'],
            'minimum_order_quantity' => ['nullable', 'numeric', 'gt:0', 'decimal:0,3'],
            'publish' => ['boolean'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function attributes(): array
    {
        return ['material_lot_id' => 'lot', 'price' => 'price per kg', 'own_material_type' => 'plastic type', 'own_quantity' => 'quantity (kg)', 'own_source_note' => 'where it came from'];
    }
}
