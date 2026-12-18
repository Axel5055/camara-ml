<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chambers', function (Blueprint $table) {
            $table->unsignedTinyInteger('plan_columns')->default(10)->after('name');
            $table->unsignedTinyInteger('plan_rows')->default(10)->after('plan_columns');
        });

        Schema::create('chamber_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->restrictOnDelete();
            $table->string('name', 40);
            $table->unsignedTinyInteger('grid_column');
            $table->unsignedTinyInteger('grid_row');
            $table->unsignedTinyInteger('column_span')->default(1);
            $table->unsignedTinyInteger('row_span')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['chamber_id', 'name']);
        });

        Schema::table('entry_items', function (Blueprint $table) {
            $table->foreignId('chamber_section_id')->nullable()->after('product_id')->constrained('chamber_sections')->restrictOnDelete();
        });

        Schema::table('boxes', function (Blueprint $table) {
            $table->foreignId('chamber_section_id')->nullable()->after('current_chamber_id')->constrained('chamber_sections')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('boxes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chamber_section_id');
        });

        Schema::table('entry_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chamber_section_id');
        });

        Schema::dropIfExists('chamber_sections');

        Schema::table('chambers', function (Blueprint $table) {
            $table->dropColumn(['plan_columns', 'plan_rows']);
        });
    }
};
