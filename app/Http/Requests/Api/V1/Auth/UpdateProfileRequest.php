<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates multipart/form-data for profile update.
 *
 * All fields are optional — only send fields you want to update.
 * Email, password, agreed_terms, and sun_lync_user_id are NOT updatable here.
 *
 * To add a new updatable field later:
 *   1. Add a rule in rules()
 *   2. Handle in AuthController::updateProfile()
 *   3. Map to SunLync in SunLyncUserService::updateClient() if applicable
 */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Coerce string booleans that arrive via multipart/form-data.
     *
     * multipart/form-data sends every value as a string, so "true"/"false"
     * must be normalised before the boolean validation rule runs.
     * Accepts: "true"/"false", "1"/"0", "yes"/"no", "on"/"off"
     */
    protected function prepareForValidation(): void
    {
        $booleanFields = [
            'location_permission_granted',
            'face_id_enabled',
        ];

        $normalized = [];
        foreach ($booleanFields as $field) {
            if ($this->has($field)) {
                $normalized[$field] = $this->toBoolean($this->input($field));
            }
        }

        if (!empty($normalized)) {
            $this->merge($normalized);
        }
    }

    private function toBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['true', '1', 'yes', 'on'], true);
    }

    public function rules(): array
    {
        return [
            // Personal
            'first_name'   => ['sometimes', 'string', 'max:100'],
            'last_name'    => ['sometimes', 'string', 'max:100'],
            'phone_number' => ['sometimes', 'string', 'max:30'],
            'gender'       => ['sometimes', 'string', 'in:Male,Female,Other'],
            'date_of_birth'=> ['sometimes', 'date', 'before:today'],

            // Profile image
            'profile_image' => [
                'sometimes',
                'file',
                'image',
                'mimes:jpg,jpeg,png,gif,webp',
                'max:' . config('upload.types.image.max_kb', 5120),
            ],

            // Location / device
            'location_permission_granted' => ['sometimes', 'boolean'],
            'latitude'                    => ['sometimes', 'numeric', 'between:-90,90'],
            'longitude'                   => ['sometimes', 'numeric', 'between:-180,180'],
            'face_id_enabled'             => ['sometimes', 'boolean'],

            // Address
            'address_line1'    => ['sometimes', 'string', 'max:255'],
            'address_line2'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'landmark'         => ['sometimes', 'nullable', 'string', 'max:255'],
            'zip_code'         => ['sometimes', 'string', 'max:20'],
            'city'             => ['sometimes', 'string', 'max:100'],
            'state'            => ['sometimes', 'string', 'max:100'],
            'country'          => ['sometimes', 'string', 'max:100'],
            'country_code'     => ['sometimes', 'string', 'max:10'],
            'place_id'         => ['sometimes', 'nullable', 'string', 'max:255'],
            'formatted_address'=> ['sometimes', 'nullable', 'string', 'max:500'],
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
