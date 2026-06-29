<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * บัญชีทดสอบ (รหัสผ่าน: password)
     * - admin@sru.local  — ผู้ดูแลระบบ
     * - staff@sru.local  — ช่างเทคนิค
     * - user@sru.local   — อาจารย์/ผู้ใช้ทั่วไป
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            QrPrintTemplateSeeder::class,
            DemoAssetTrackingSeeder::class,
        ]);
    }
}
