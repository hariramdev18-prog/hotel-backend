<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'payment_method_id',
        'transaction_id',
        'amount',
        'status',
        'payment_date',
        'notes',
        'refund_amount',
        'refund_reason',
        'refunded_at',
        'processed_by',
    ];

    protected $casts = [
        'payment_date' => 'datetime',
        'refunded_at' => 'datetime',
        'amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($payment) {
            if (!$payment->transaction_id) {
                $payment->transaction_id = 'TXN' . date('YmdHis') . rand(1000, 9999);
            }
        });
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}