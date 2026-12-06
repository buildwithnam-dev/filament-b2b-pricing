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
        $tableName = config('b2b-pricing.tables.price_list_items', 'b2b_price_list_items');
        /** @var string $priceListsTable */
        $priceListsTable = config('b2b-pricing.tables.price_lists', 'b2b_price_lists');

        Schema::create($tableName, function (Blueprint $table) use ($priceListsTable): void {
            $table->id();
            $table->foreignId('price_list_id')->constrained($priceListsTable)->cascadeOnDelete();

            match (config('b2b-pricing.morph_key_type', 'int')) {
                'uuid' => $table->uuidMorphs('priceable'),
                'ulid' => $table->ulidMorphs('priceable'),
                default => $table->numericMorphs('priceable'),
            };

            $table->string('adjustment_type', 20);
            $table->bigInteger('value');
            $table->unsignedInteger('min_qty')->nullable();
            $table->unsignedInteger('qty_step')->nullable();
            $table->timestamps();

            $table->unique(['price_list_id', 'priceable_type', 'priceable_id'], 'b2b_pli_list_priceable_unique');
        });
    }

    public function down(): void
    {
        /** @var string $tableName */
        $tableName = config('b2b-pricing.tables.price_list_items', 'b2b_price_list_items');

        Schema::dropIfExists($tableName);
    }
};
