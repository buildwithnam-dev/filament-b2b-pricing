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
        $tableName = config('b2b-pricing.tables.customer_group_members', 'b2b_customer_group_members');
        /** @var string $groupsTable */
        $groupsTable = config('b2b-pricing.tables.customer_groups', 'b2b_customer_groups');

        Schema::create($tableName, function (Blueprint $table) use ($groupsTable): void {
            $table->id();
            $table->foreignId('customer_group_id')->constrained($groupsTable)->cascadeOnDelete();
            $table->morphs('customer');
            $table->timestamps();

            $table->unique(['customer_type', 'customer_id'], 'b2b_cgm_customer_unique');
        });
    }

    public function down(): void
    {
        /** @var string $tableName */
        $tableName = config('b2b-pricing.tables.customer_group_members', 'b2b_customer_group_members');

        Schema::dropIfExists($tableName);
    }
};
