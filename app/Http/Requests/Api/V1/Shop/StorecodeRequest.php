<?php

namespace App\Http\Requests\Api\V1\Shop;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates the storecode query parameter required by store-scoped shop endpoints:
 *   GET /api/v1/shop/get-employees
 *   GET /api/v1/shop/get-products
 *   GET /api/v1/shop/get-payment-types
 */
class StorecodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'storecode' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'storecode.required' => 'Missing required param: storecode',
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422)
        );
    }
}
