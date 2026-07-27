<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('category_fields', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('category_id');
            $table->string('field_key', 100);
            $table->string('label', 150);

            $table->string('data_type', 50);

            $table->boolean('is_required')->default(false);
            $table->boolean('is_filterable')->default(false);
            $table->boolean('is_searchable')->default(false);
            $table->boolean('is_sortable')->default(false);


            $table->string('unit_group', 50)->nullable();

            $table->json('validation_rules')->nullable();

            $table->json('ui_configuration')->nullable();

            $table->json('options')->nullable();

            $table->unsignedInteger('display_order')->default(0);
            $table->string('status', 30)->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->index('category_id');
            $table->index('field_key');
            $table->index('data_type');
            $table->index('status');

            $table->index([
                'category_id',
                'status',
                'display_order',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_fields');
    }
};