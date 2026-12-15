<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('AdminUserSeeder hanya boleh dijalankan pada environment local atau testing.');
        }

        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            throw new RuntimeException('Kolom users.role belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
        }

        $email = (string) env('ADMIN_EMAIL', 'admin@apotek.test');
        $password = (string) env('ADMIN_PASSWORD', 'password123');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            throw new InvalidArgumentException('ADMIN_EMAIL harus valid dan ADMIN_PASSWORD minimal 8 karakter.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Admin Apotek Karya Sehat',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
            ]
        );
    }
}
