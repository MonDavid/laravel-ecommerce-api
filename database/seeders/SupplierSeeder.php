<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Supplier;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        Supplier::create([
            'name' => 'Apple Distribution Ltd.',
            'email' => 'contact@appledist.com',
            'phone' => '+1-800-111-2222',
            'address' => 'Cupertino, CA, USA',
        ]);

        Supplier::create([
            'name' => 'Samsung Electronics Supply',
            'email' => 'sales@samsung-supply.com',
            'phone' => '+82-2-1234-5678',
            'address' => 'Seoul, South Korea',
        ]);

        Supplier::create([
            'name' => 'Global Tech Wholesale',
            'email' => 'info@globaltech.com',
            'phone' => '+1-212-555-9988',
            'address' => 'New York, USA',
        ]);
    }
}
