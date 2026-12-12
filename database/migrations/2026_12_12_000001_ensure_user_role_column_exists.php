<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('pelanggan')->after('password');
            });
        }

        DB::table('users')
            ->whereNull('role')
            ->update(['role' => 'pelanggan']);
    }

    public function down(): void
    {
        // Keep the role column: accounts may have been created or updated since this repair.
    }
};
