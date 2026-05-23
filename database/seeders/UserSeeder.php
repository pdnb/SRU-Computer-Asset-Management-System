<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        User::query()->updateOrCreate(
            ['email' => 'admin@sru.local'],
            [
                'name' => 'ผู้ดูแลระบบ (Demo)',
                'password' => $password,
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'staff@sru.local'],
            [
                'name' => 'ช่างเทคนิค (Demo)',
                'password' => $password,
                'role' => UserRole::Staff,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'user@sru.local'],
            [
                'name' => 'อาจารย์ผู้สอน (Demo)',
                'password' => $password,
                'role' => UserRole::User,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
