<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planting_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('field_id')->constrained('fields')->cascadeOnDelete();
            $table->string('stage_name');
            $table->unsignedTinyInteger('sequence_order');
            $table->date('planned_date');
            $table->date('actual_date')->nullable();
            $table->string('status', 30)->default('dijadwalkan');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['field_id', 'sequence_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planting_schedules');
    }
};
