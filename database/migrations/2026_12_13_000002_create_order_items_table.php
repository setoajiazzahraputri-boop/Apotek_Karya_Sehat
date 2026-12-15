<?php

use Illuminate\Database\Migrations\Migration;

class CreateOrderItemsTable extends Migration
{
    public function up()
    {
        // Replaced by the normalized order_items schema in migration 000103.
    }

    public function down()
    {
        // Intentionally empty: this legacy migration no longer owns the order_items table.
    }
}
