<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /** @var string $tableName */
        $tableName = config('b2b-pricing.tables.price_list_item_tiers', 'b2b_price_list_item_tiers');
        /** @var string $itemsTable */
        $itemsTable = config('b2b-pricing.tables.price_list_items', 'b2b_price_list_items');

        Schema::create($tableName, function (Blueprint $table) use ($itemsTable): void {
            $table->id();
            $table->foreignId('price_list_item_id')->constrained($itemsTable)->cascadeOnDelete();
            $table->unsignedInteger('min_qty');
            $table->string('adjustment_type', 20);
            $table->bigInteger('value');
            $table->timestamps();

            $table->unique(['price_list_item_id', 'min_qty'], 'b2b_plit_item_min_qty_unique');
        });
    }

    public function down(): void
    {
        /** @var string $tableName */
        $tableName = config('b2b-pricing.tables.price_list_item_tiers', 'b2b_price_list_item_tiers');

        Schema::dropIfExists($tableName);
    }
};
