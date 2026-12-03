<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('harvest_id')->constrained('harvests')->cascadeOnDelete();
            $table->foreignId('officer_id')->constrained('field_officers')->cascadeOnDelete();
            $table->timestamp('inspected_at');
            $table->string('leaf_position', 20);   // wrapper | binder | filler
            $table->char('grade', 1)->nullable();  // A | B | C
            $table->decimal('moisture_pct', 5, 2)->nullable();
            $table->decimal('leaf_integrity', 5, 2)->nullable();
            $table->string('color', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
