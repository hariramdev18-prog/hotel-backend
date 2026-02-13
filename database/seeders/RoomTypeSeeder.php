<?php

namespace Database\Seeders;

use App\Models\RoomType;
use Illuminate\Database\Seeder;

class RoomTypeSeeder extends Seeder
{
    public function run(): void
    {
        RoomType::create([
            'name' => 'Single Room',
            'description' => 'Cozy room perfect for solo travelers',
            'price_per_night' => 50.00,
            'capacity' => 1,
            'amenities' => json_encode(['WiFi', 'TV', 'Air Conditioning', 'Mini Bar']),
        ]);

        RoomType::create([
            'name' => 'Double Room',
            'description' => 'Comfortable room with a double bed',
            'price_per_night' => 80.00,
            'capacity' => 2,
            'amenities' => json_encode(['WiFi', 'TV', 'Air Conditioning', 'Mini Bar', 'Coffee Maker']),
        ]);

        RoomType::create([
            'name' => 'Deluxe Suite',
            'description' => 'Spacious suite with premium amenities',
            'price_per_night' => 150.00,
            'capacity' => 4,
            'amenities' => json_encode([
                'WiFi', 'Smart TV', 'Air Conditioning', 'Mini Bar',
                'Coffee Maker', 'Bathtub', 'City View', 'Room Service'
            ]),
        ]);

        RoomType::create([
            'name' => 'Family Room',
            'description' => 'Large room designed for families',
            'price_per_night' => 120.00,
            'capacity' => 5,
            'amenities' => json_encode([
                'WiFi', 'TV', 'Air Conditioning', 'Mini Bar',
                'Coffee Maker', 'Extra Beds', 'Play Area'
            ]),
        ]);

        RoomType::create([
            'name' => 'Presidential Suite',
            'description' => 'Luxurious suite with top-tier amenities',
            'price_per_night' => 300.00,
            'capacity' => 6,
            'amenities' => json_encode([
                'WiFi', 'Smart TV', 'Air Conditioning', 'Mini Bar',
                'Coffee Maker', 'Jacuzzi', 'Ocean View', 'Butler Service',
                'Private Balcony', 'Kitchen', 'Living Room'
            ]),
        ]);
    }
}
