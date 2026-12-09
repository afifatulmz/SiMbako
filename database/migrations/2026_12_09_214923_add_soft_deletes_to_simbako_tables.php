<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'districts',
            'warehouses',
            'seasons',
            'varieties',
            'grade_standards',
            'field_officers',
            'farmers',
            'fields',
            'planting_schedules',
            'harvests',
            'inspections',
        ];

        foreach ($tables as $tableName) {
            if (! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->softDeletes();
                });
            }
        }
    }

    public function down(): void
    {
        $tables = [
            'inspections',
            'harvests',
            'planting_schedules',
            'fields',
            'farmers',
            'field_officers',
            'grade_standards',
            'varieties',
            'seasons',
            'warehouses',
            'districts',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
