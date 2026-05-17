<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'discount_type' => 'required|in:percentage,flat',
            'discount_value' => 'required|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'total_limit' => 'required|integer|min:0',
            'per_user_limit' => 'nullable|integer|min:1',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|in:active,inactive'
        ];

        // Handle unique validation using Rule class for better PostgreSQL compatibility
        if ($this->isMethod('POST')) {
            // Creating new coupon
            $rules['code'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('coupons', 'code')
            ];
        } else {
            // Updating existing coupon
            $coupon = $this->route('coupon');
            $rules['code'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('coupons', 'code')->ignore($coupon->id)
            ];
        }

        return $rules;
    }
}
