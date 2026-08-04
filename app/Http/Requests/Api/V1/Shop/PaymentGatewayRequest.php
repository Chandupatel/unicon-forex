<?php

namespace App\Http\Requests\Api\V1\Shop;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates query parameters for GET /api/v1/shop/get-payment-gateway.
 *
 * storecode — required; identifies the store
 * type      — required; must be exactly "POS" (in-store terminal) or "Web" (online/app)
 */
class PaymentGatewayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'storecode' => ['required', 'string'],
            'type'      => ['required', 'string', 'in:POS,Web'],
        ];
    }

    public function messages(): array
    {
        return [
            'storecode.required' => 'Missing required param: storecode',
            'type.required'      => 'Missing required param: type',
            'type.in'            => 'type must be POS or Web',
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
