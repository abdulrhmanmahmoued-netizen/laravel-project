<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validation shared by product create and update. Authorization is done by the isAdmin route middleware. */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_name' => ['required', 'string', 'min:5', 'max:60'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'product_price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'product_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
