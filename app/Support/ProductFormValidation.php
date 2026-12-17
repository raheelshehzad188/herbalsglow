<?php

namespace App\Support;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Request;

class ProductFormValidation
{
    public static function rules(): array
    {
        return [
            'product_name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            'selling_price' => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0',
            'product_quantity' => 'nullable|integer|min:0',
            'shipping_price' => 'nullable|numeric|min:0',
            'category_id' => 'required',
            'brand' => 'nullable',
            'subcategory_id' => 'nullable',
            'short_discriiption' => 'nullable|string',
            'product_details' => 'nullable|string',
            'add_info' => 'nullable|string',
            'tags' => 'nullable|string|max:1000',
            'size' => 'nullable|string|max:100',
            'made_in' => 'nullable|string|max:100',
            'ptype' => 'nullable|string|max:100',
            'stitle' => 'nullable|string|max:70',
            'sdescription' => 'nullable|string|max:160',
            'skeywords' => 'nullable|string|max:500',
            'image_one' => 'nullable',
            'gallary_images' => 'nullable',
        ];
    }

    public static function messages(): array
    {
        return [
            'product_name.required' => 'Product name is required.',
            'slug.required' => 'URL handle (slug) is required.',
            'slug.regex' => 'URL handle must be lowercase letters, numbers and hyphens only.',
            'selling_price.required' => 'Selling price is required.',
            'selling_price.numeric' => 'Selling price must be a number.',
            'discount_price.numeric' => 'Discount price must be a number.',
            'product_quantity.integer' => 'Quantity must be a whole number.',
            'category_id.required' => 'Please select a category.',
            'stitle.max' => 'SEO title must be 70 characters or less.',
            'sdescription.max' => 'Meta description must be 160 characters or less.',
        ];
    }

    public static function makeValidator(Request $request): Validator
    {
        $validator = \Validator::make($request->all(), self::rules(), self::messages());
        $validator->after(function ($v) use ($request) {
            $sell = $request->input('selling_price');
            $disc = $request->input('discount_price');
            if ($sell !== null && $sell !== '' && $disc !== null && $disc !== ''
                && is_numeric($sell) && is_numeric($disc) && (float) $disc > (float) $sell) {
                $v->errors()->add('discount_price', 'Discount / compare price cannot be higher than selling price.');
            }
        });

        return $validator;
    }
}