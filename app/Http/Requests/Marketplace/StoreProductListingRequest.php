<?php

namespace App\Http\Requests\Marketplace;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Developer 3. */
class StoreProductListingRequest extends FormRequest
{
    public const CATEGORIES = ['bags', 'baskets', 'furniture', 'home_decor', 'building_materials', 'fashion', 'toys', 'other'];

    public const CONDITIONS = ['new', 'used'];

    public function authorize(): bool
    {
        return $this->user()->can('createProduct', Listing::class);
    }

    /** Empty "Choose a lot" rows mean no lot: products may be made from the artisan's own materials. */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('materials'))) {
            $this->merge(['materials' => array_values(array_filter($this->input('materials'), fn ($row) => is_array($row) && ! empty($row['material_lot_id'])))]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'gt:0', 'max:9999999', 'decimal:0,2'],
            'location' => ['nullable', 'string', 'max:100'],
            'product_category' => ['required', Rule::in(self::CATEGORIES)],
            'product_condition' => ['required', Rule::in(self::CONDITIONS)],
            'production_quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            // Optional: an artisan may use their own materials instead of a tracked lot.
            'materials' => ['nullable', 'array', 'max:10'],
            'materials.*.material_lot_id' => ['required', 'integer', 'distinct', 'exists:material_lots,id'],
            'materials.*.quantity_used' => ['nullable', 'numeric', 'gt:0', 'decimal:0,3'],
            'publish' => ['boolean'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function attributes(): array
    {
        return ['materials' => 'materials used', 'materials.*.material_lot_id' => 'lot', 'production_quantity' => 'pieces made'];
    }
}
