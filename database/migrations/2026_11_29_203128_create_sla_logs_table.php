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
        Schema::create('sla_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')
                ->constrained('assignments')
                ->cascadeOnDelete()
                ->unique();
            $table->foreignId('report_id')
                ->nullable()
                ->constrained('reports')
                ->nullOnDelete();
            $table->foreignId('officer_id')
                ->constrained('maintenance_officers')
                ->cascadeOnDelete();
            $table->string('priority_level', 20);
            $table->timestamp('due_at');
            $table->timestamp('resolved_at')->nullable();
            $table->string('compliance_status', 30)->index();
            $table->unsignedInteger('delay_minutes')->default(0);
            $table->timestamp('breach_logged_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sla_logs');
    }
};
