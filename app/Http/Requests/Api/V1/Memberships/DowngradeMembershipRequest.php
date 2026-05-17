<?php

namespace App\Http\Requests\Api\V1\Memberships;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class DowngradeMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'membership_id'               => ['required', 'string'],
            'downgrade_membership_number' => ['required', 'string'],
            'next_dues_amount'            => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'membership_id.required'               => 'The current membership ID is required.',
            'downgrade_membership_number.required' => 'The downgrade plan number is required.',
            'next_dues_amount.required'            => 'The next dues amount is required.',
            'next_dues_amount.numeric'             => 'The next dues amount must be a number.',
            'next_dues_amount.min'                 => 'The next dues amount must be 0 or greater.',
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
