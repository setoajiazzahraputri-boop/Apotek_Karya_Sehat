<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Replaced by the normalized orders schema in migration 000102.
    }

    public function down(): void
    {
        // Intentionally empty: this legacy migration no longer owns the orders table.
    }
};