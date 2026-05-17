<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'title',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_amount',
        'total_limit',
        'per_user_limit',
        'used',
        'total_discount',
        'start_date',
        'end_date',
        'status',
        'is_deleted'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_deleted' => 'boolean'
    ];

    protected $dates = ['deleted_at'];
}
