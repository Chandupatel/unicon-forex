<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates the V1 signup payload.
 *
 * Required fields: first_name, last_name, email, phone_number, agreed_terms, password
 * All other fields are optional and forwarded to SunLync where applicable.
 *
 * To add a new signup field later:
 *   1. Add a rule here in rules()
 *   2. Map it in SunLyncUserService::register() if it maps to a SunLync field
 *   3. Add the column to users table via a new migration
 *   4. Add to User::$fillable
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Required
            'first_name'   => ['required', 'string', 'max:100'],
            'last_name'    => ['required', 'string', 'max:100'],
            'email'        => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:30'],
            'agreed_terms' => ['required', 'boolean', 'accepted'],
            'password'     => ['required', 'string', 'min:8'],

            // Optional consent flags
            'agreed_new_client_release'   => ['nullable', 'boolean'],
            'agreed_promo_communications' => ['nullable', 'boolean'],

            // Optional profile
            'gender'        => ['nullable', 'string', 'in:Male,Female,Other'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],

            // Optional location / device
            'location_permission_granted' => ['nullable', 'boolean'],
            'latitude'                    => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'                   => ['nullable', 'numeric', 'between:-180,180'],
            'face_id_enabled'             => ['nullable', 'boolean'],

            // Optional address
            'address_line1'    => ['nullable', 'string', 'max:255'],
            'address_line2'    => ['nullable', 'string', 'max:255'],
            'landmark'         => ['nullable', 'string', 'max:255'],
            'zip_code'         => ['nullable', 'string', 'max:20'],
            'city'             => ['nullable', 'string', 'max:100'],
            'state'            => ['nullable', 'string', 'max:100'],
            'country'          => ['nullable', 'string', 'max:100'],
            'country_code'     => ['nullable', 'string', 'max:10'],
            'place_id'         => ['nullable', 'string', 'max:255'],
            'formatted_address'=> ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'       => 'An account with this email already exists.',
            'agreed_terms.accepted' => 'You must accept the terms and conditions to register.',
            'password.min'       => 'Password must be at least 8 characters.',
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
