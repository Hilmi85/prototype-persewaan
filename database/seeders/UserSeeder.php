<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRoleId = Role::where('role_name', 'admin')->value('id');
        $customerRoleId = Role::where('role_name', 'customer')->value('id');

        $admin = User::withTrashed()->firstOrNew(['username' => 'admin']);
        $admin->fill([
            'fullname' => 'Administrator Quin Salon',
            'email' => 'admin@quinsalon.com',
            'email_verified_at' => now(),
            'phone' => '081234567890',
            'address' => 'Jombang',
            'role_id' => $adminRoleId,
            'deleted_at' => null,
        ]);
        if (! $admin->exists || filled(config('rental.seed_admin_password'))) {
            $admin->password = Hash::make(
                config('rental.seed_admin_password') ?: Str::password(32)
            );
        }
        $admin->save();

        $customer = User::withTrashed()->firstOrNew(['username' => 'customer.demo']);
        $customer->fill([
            'fullname' => 'Customer Demo',
            'email' => 'customer@example.com',
            'email_verified_at' => now(),
            'phone' => '081234567891',
            'address' => 'Jombang',
            'role_id' => $customerRoleId,
            'deleted_at' => null,
        ]);
        if (! $customer->exists || filled(config('rental.seed_customer_password'))) {
            $customer->password = Hash::make(
                config('rental.seed_customer_password') ?: Str::password(32)
            );
        }
        $customer->save();
    }
}
