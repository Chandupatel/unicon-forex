<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Http\Requests\CouponRequest;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index()
    {
        $coupons = Coupon::paginate(10);
        $mostUsed = Coupon::orderBy('used', 'desc')->take(5)->get();
        
        return view('coupons.index', compact('coupons', 'mostUsed'));
    }

    public function create()
    {
        return view('coupons.create');
    }

    public function store(CouponRequest $request)
    {
        $data = $request->validated();
        
        // Convert empty strings to null for all nullable fields
        $nullableFields = ['max_discount', 'min_amount', 'per_user_limit'];
        foreach ($nullableFields as $field) {
            if (array_key_exists($field, $data) && ($data[$field] === '' || $data[$field] === null)) {
                $data[$field] = null;
            }
        }
        
        // Set default values for required fields
        $data['used'] = 0;
        $data['total_discount'] = 0.00;
        $data['is_deleted'] = false;
        
        // Ensure numeric fields are properly cast
        if (isset($data['discount_value'])) {
            $data['discount_value'] = (float) $data['discount_value'];
        }
        if (isset($data['total_limit'])) {
            $data['total_limit'] = (int) $data['total_limit'];
        }
        
        Coupon::create($data);
        return redirect()->route('coupons.index')->with('success', 'Coupon created successfully!');
    }

    public function show(Coupon $coupon)
    {
        return view('coupons.show', compact('coupon'));
    }

    public function edit(Coupon $coupon)
    {
        return view('coupons.edit', compact('coupon'));
    }

    public function update(CouponRequest $request, Coupon $coupon)
    {
        $data = $request->validated();
        
        // Convert empty strings to null for numeric fields
        $numericFields = ['max_discount', 'min_amount', 'per_user_limit'];
        foreach ($numericFields as $field) {
            if (isset($data[$field]) && $data[$field] === '') {
                $data[$field] = null;
            }
        }
        
        $coupon->update($data);
        return redirect()->route('coupons.index')->with('success', 'Coupon updated successfully!');
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete(); // Use soft delete
        return redirect()->route('coupons.index')->with('success', 'Coupon deleted successfully!');
    }

    public function toggleStatus(Coupon $coupon)
    {
        $newStatus = $coupon->status === 'active' ? 'inactive' : 'active';
        $coupon->update(['status' => $newStatus]);
        return redirect()->route('coupons.index')->with('success', 'Coupon status updated!');
    }
}
