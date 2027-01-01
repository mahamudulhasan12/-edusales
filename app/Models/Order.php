<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'order_number', 'customer_name', 'phone', 'email', 'address',
        'district', 'upazila', 'postal_code', 'notes', 'payment_method', 'status',
        'payment_status', 'transaction_id', 'subtotal', 'discount', 'delivery_charge', 'total',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
