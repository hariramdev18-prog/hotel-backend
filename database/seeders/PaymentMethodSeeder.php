<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        PaymentMethod::create([
            'name' => 'Cash',
            'code' => 'cash',
            'is_active' => true,
        ]);

        PaymentMethod::create([
            'name' => 'Credit Card',
            'code' => 'credit_card',
            'is_active' => true,
        ]);

        PaymentMethod::create([
            'name' => 'Debit Card',
            'code' => 'debit_card',
            'is_active' => true,
        ]);

        PaymentMethod::create([
            'name' => 'Bank Transfer',
            'code' => 'bank_transfer',
            'is_active' => true,
        ]);

        PaymentMethod::create([
            'name' => 'Mobile Payment',
            'code' => 'mobile_payment',
            'is_active' => true,
        ]);

        PaymentMethod::create([
            'name' => 'PayPal',
            'code' => 'paypal',
            'is_active' => true,
        ]);
    }
}