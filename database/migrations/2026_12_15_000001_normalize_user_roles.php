<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::table('users')
            ->whereNull('role')
            ->orWhereNotIn('role', ['admin', 'customer'])
            ->update(['role' => 'customer']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('customer')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::table('users')
            ->where('role', 'customer')
            ->update(['role' => 'pelanggan']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('pelanggan')->change();
        });
    }
};
