<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_standards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->string('leaf_position', 20); // wrapper | binder | filler
            $table->char('grade', 1);             // A | B | C
            $table->decimal('min_moisture', 5, 2)->nullable();
            $table->decimal('max_moisture', 5, 2)->nullable();
            $table->decimal('min_integrity', 5, 2)->nullable();
            $table->string('color_criteria', 100)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['warehouse_id', 'leaf_position', 'grade']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_standards');
    }
};
