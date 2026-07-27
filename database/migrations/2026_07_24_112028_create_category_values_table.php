<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('category_values', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('listing_id');
            $table->uuid('category_field_id');
            $table->text('value_text')->nullable();
            $table->decimal('value_number', 20, 6)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();
            $table->dateTime('value_datetime')->nullable();
            $table->string('value_option', 150)->nullable();
            $table->json('value_json')->nullable();
            $table->string('unit_code', 50)->nullable();

            $table->unsignedInteger('value_order')->default(0);

            $table->timestamps();

            $table->index('listing_id');
            $table->index('category_field_id');

            $table->index([
                'listing_id',
                'category_field_id',
            ]);

            $table->index([
                'category_field_id',
                'value_number',
            ]);

            $table->index([
                'category_field_id',
                'value_option',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_values');
    }
};