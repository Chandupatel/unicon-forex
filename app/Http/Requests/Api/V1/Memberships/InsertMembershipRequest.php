<?php

namespace App\Http\Requests\Api\V1\Memberships;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates the insert-membership payload.
 *
 * storecode and employee_number are optional — the controller
 * falls back to the configured SunLync defaults when omitted.
 */
class InsertMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'membership_number' => ['required', 'string'],
            'storecode'         => ['sometimes', 'string'],
            'employee_number'   => ['sometimes', 'string'],
            'draw_day'          => ['sometimes', 'string', 'regex:/^\d{2}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'membership_number.required' => 'The membership plan number is required.',
            'draw_day.regex'             => 'The draw day must be a two-digit string (e.g. "01", "15").',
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
