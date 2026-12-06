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
        $tableName = config('b2b-pricing.tables.price_lists', 'b2b_price_lists');
        /** @var string $groupsTable */
        $groupsTable = config('b2b-pricing.tables.customer_groups', 'b2b_customer_groups');

        Schema::create($tableName, function (Blueprint $table) use ($groupsTable): void {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 60)->unique();
            $table->string('scope', 20);
            $table->foreignId('customer_group_id')->nullable()->constrained($groupsTable)->nullOnDelete();

            match (config('b2b-pricing.morph_key_type', 'int')) {
                'uuid' => $table->nullableUuidMorphs('customer'),
                'ulid' => $table->nullableUlidMorphs('customer'),
                default => $table->nullableNumericMorphs('customer'),
            };

            $table->char('currency', 3)->nullable();
            $table->integer('priority')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scope', 'is_active']);
            $table->index('customer_group_id');
        });
    }

    public function down(): void
    {
        /** @var string $tableName */
        $tableName = config('b2b-pricing.tables.price_lists', 'b2b_price_lists');

        Schema::dropIfExists($tableName);
    }
};
