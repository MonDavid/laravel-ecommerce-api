<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Admin User
        |--------------------------------------------------------------------------
        */

        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $adminRole = Role::where('slug', 'admin')->first();
        $admin->roles()->sync([$adminRole->id]);


        /*
        |--------------------------------------------------------------------------
        | Customer User (Optional)
        |--------------------------------------------------------------------------
        */

        $customer = User::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => Hash::make('password123'),
        ]);

        $customerRole = Role::where('slug', 'user')->first();
        $customer->roles()->sync([$customerRole->id]);
    }
}
