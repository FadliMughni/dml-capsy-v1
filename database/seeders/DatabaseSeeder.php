<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CompanyProfileSeeder::class,
            ProductSeeder::class,
            InquirySeeder::class,
            OrderSeeder::class, // Member Portal (UC-07 s/d UC-12)
        ]);
    }
}
