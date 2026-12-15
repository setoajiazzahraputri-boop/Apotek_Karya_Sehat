<?php

use Illuminate\Database\Migrations\Migration;

class CreateOrdersTable extends Migration
{
    public function up()
    {
        // Replaced by the normalized orders schema in migration 000102.
    }

    public function down()
    {
        // Intentionally empty: this legacy migration no longer owns the orders table.
    }
}
