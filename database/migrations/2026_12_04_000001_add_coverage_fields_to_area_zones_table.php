<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('area_zones', function (Blueprint $table) {
            $table->foreignId('location_id')
                ->nullable()
                ->after('id')
                ->constrained('locations')
                ->cascadeOnDelete();
            $table->unique('code');
            $table->string('block_coordinates', 255)->nullable()->after('name');
            $table->time('operating_hours_start')->nullable()->after('block_coordinates');
            $table->time('operating_hours_end')->nullable()->after('operating_hours_start');
            $table->string('pic_name', 150)->nullable()->after('operating_hours_end');
            $table->string('pic_contact_phone', 30)->nullable()->after('pic_name');
            $table->text('coverage_notes')->nullable()->after('pic_contact_phone');
            $table->boolean('is_active')->default(true)->after('coverage_notes');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('area_zones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
            $table->dropUnique(['code']);
            $table->dropColumn([
                'block_coordinates',
                'operating_hours_start',
                'operating_hours_end',
                'pic_name',
                'pic_contact_phone',
                'coverage_notes',
                'is_active',
            ]);
            $table->dropSoftDeletes();
        });
    }
};
