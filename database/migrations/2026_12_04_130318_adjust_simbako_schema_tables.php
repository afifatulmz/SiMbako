<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grade_standards', function (Blueprint $table): void {
            $table->decimal('reference_price_per_kg', 12, 2)->nullable()->after('color_criteria');
        });

        Schema::table('farmers', function (Blueprint $table): void {
            $table->string('email')->nullable()->unique()->after('full_name');
            $table->text('nik')->nullable()->change();
        });

        Schema::table('fields', function (Blueprint $table): void {
            $table->date('planting_date')->nullable()->after('boundary');
            $table->string('photo_path')->nullable()->after('planting_date');
        });

        Schema::table('harvests', function (Blueprint $table): void {
            $table->string('note_number', 30)->unique()->after('season_id');
        });

        Schema::table('inspections', function (Blueprint $table): void {
            $table->foreignId('officer_id')->nullable()->change();
            $table->foreignId('inspector_id')->nullable()->after('officer_id')->constrained('users')->nullOnDelete();
            $table->string('tobacco_condition', 20)->default('kering')->after('inspected_at');
            $table->decimal('weight_kg', 10, 2)->default(0)->after('grade');
            $table->string('photo_path')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('inspections', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('inspector_id');
            $table->dropColumn(['tobacco_condition', 'weight_kg', 'photo_path']);
            $table->foreignId('officer_id')->nullable(false)->change();
        });

        Schema::table('harvests', function (Blueprint $table): void {
            $table->dropUnique(['note_number']);
            $table->dropColumn('note_number');
        });

        Schema::table('fields', function (Blueprint $table): void {
            $table->dropColumn(['planting_date', 'photo_path']);
        });

        Schema::table('farmers', function (Blueprint $table): void {
            $table->dropUnique(['email']);
            $table->dropColumn('email');
            $table->string('nik', 16)->nullable()->change();
        });

        Schema::table('grade_standards', function (Blueprint $table): void {
            $table->dropColumn('reference_price_per_kg');
        });
    }
};
