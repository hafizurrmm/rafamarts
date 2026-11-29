<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** কুরিয়ার থেকে হাতে পাওয়া টাকার এন্ট্রি */
class CourierPayment extends Model
{
    protected $fillable = ['courier_name', 'amount', 'paid_at', 'note'];

    protected $casts = ['paid_at' => 'date', 'amount' => 'float'];
}
