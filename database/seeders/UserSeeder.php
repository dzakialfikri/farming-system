<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::unguard();

        User::updateOrCreate(['username' => 'owner'], [
            'name' => 'Owner GOLD GLORY',
            'email' => 'owner@farming.test',
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        $supervisor = User::updateOrCreate(['username' => 'supervisor'], [
            'name' => 'Supervisor Utama',
            'email' => 'supervisor@farming.test',
            'password' => Hash::make('password123'),
            'role' => 'supervisor',
            'is_active' => true,
        ]);

        User::updateOrCreate(['username' => 'farmer1'], [
            'name' => 'Farmer Satu',
            'email' => 'farmer1@farming.test',
            'password' => Hash::make('password123'),
            'role' => 'farmer',
            'supervisor_id' => $supervisor->id,
            'is_active' => true,
        ]);

        User::updateOrCreate(['username' => 'farmer2'], [
            'name' => 'Farmer Dua',
            'email' => 'farmer2@farming.test',
            'password' => Hash::make('password123'),
            'role' => 'farmer',
            'supervisor_id' => $supervisor->id,
            'is_active' => true,
        ]);

        User::reguard();
    }
}