<?php

namespace App\Http\Requests\Api\V1\Bookings;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates the POST /api/v1/bookings/create-booking payload.
 *
 * clientNumber is NOT accepted from the request — it is derived from the
 * authenticated user's sun_lync_user_id to prevent cross-client data access.
 */
class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'storecode'      => ['required', 'string'],
            'employeeNumber' => ['required', 'string'],
            'productNumber'  => ['required', 'string'],
            'pricePerUnit'   => ['required', 'numeric', 'min:0'],
            'tax1'           => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'storecode.required'      => 'Missing required field: storecode',
            'employeeNumber.required' => 'Missing required field: employeeNumber',
            'productNumber.required'  => 'Missing required field: productNumber',
            'pricePerUnit.required'   => 'Missing required field: pricePerUnit',
            'pricePerUnit.numeric'    => 'pricePerUnit must be a numeric value.',
            'pricePerUnit.min'        => 'pricePerUnit must be 0 or greater.',
            'tax1.required'           => 'Missing required field: tax1',
            'tax1.numeric'            => 'tax1 must be a numeric value.',
            'tax1.min'                => 'tax1 must be 0 or greater.',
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
