<?php

namespace App\Http\Requests\Api\V1\Memberships;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UnfreezeMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'membership_id'          => ['required', 'string'],
            'inc_affiliated_package' => ['required', 'integer', 'in:0,1'],
        ];
    }

    public function messages(): array
    {
        return [
            'membership_id.required'          => 'The membership ID is required.',
            'inc_affiliated_package.required' => 'The inc_affiliated_package flag is required.',
            'inc_affiliated_package.in'       => 'The inc_affiliated_package must be 0 or 1.',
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
