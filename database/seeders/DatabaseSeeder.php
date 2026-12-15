<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DatabaseSeeder hanya boleh dijalankan pada environment local atau testing.');
        }

        $this->call([
            AdminUserSeeder::class,
            PharmacyDomainSeeder::class,
        ]);

        $this->call(OrderSeeder::class);
    }
}
