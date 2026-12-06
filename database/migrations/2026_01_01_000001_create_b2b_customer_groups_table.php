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
        $tableName = config('b2b-pricing.tables.customer_groups', 'b2b_customer_groups');

        Schema::create($tableName, function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        /** @var string $tableName */
        $tableName = config('b2b-pricing.tables.customer_groups', 'b2b_customer_groups');

        Schema::dropIfExists($tableName);
    }
};
