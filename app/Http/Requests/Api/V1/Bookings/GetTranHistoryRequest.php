<?php

namespace App\Http\Requests\Api\V1\Bookings;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates query params for GET /api/v1/bookings/get-tran-history.
 */
class GetTranHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'startdate' => ['required', 'date_format:Y-m-d'],
            'enddate'   => ['required', 'date_format:Y-m-d', 'after_or_equal:startdate'],
        ];
    }

    public function messages(): array
    {
        return [
            'startdate.required'           => 'Missing required field: startdate',
            'startdate.date_format'        => 'startdate must be in YYYY-MM-DD format.',
            'enddate.required'             => 'Missing required field: enddate',
            'enddate.date_format'          => 'enddate must be in YYYY-MM-DD format.',
            'enddate.after_or_equal'       => 'enddate must be on or after startdate.',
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
