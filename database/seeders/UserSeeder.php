<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAccount('admin@smartwaste.com', 'KCCA Operations Administrator', 'admin', '0700000001');
        $this->seedAccount('collector@smartwaste.com', 'Kampala Collection Officer', 'collector', '0700000002');
        $this->seedAccount('resident@smartwaste.com', 'Central Kampala Resident', 'resident', '0700000003', 'Kampala Central');
    }

    private function seedAccount(string $email, string $name, string $role, string $phone, ?string $address = null): void
    {
        $user = User::firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;

        $user->name = $name;
        $user->role = $role;
        $user->phone = $phone;

        if ($address !== null) {
            $user->address = $address;
        }

        if ($isNew) {
            $user->password = Hash::make('password');
        }

        $user->save();
    }
}