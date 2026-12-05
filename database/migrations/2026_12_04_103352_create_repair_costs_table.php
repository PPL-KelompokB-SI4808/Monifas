
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_costs', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->foreignId('repair_id')
                ->unique()
                ->constrained('repairs')
                ->cascadeOnDelete();

            $table->decimal('material_cost', 15, 2)->default(0);
            $table->decimal('vendor_service_cost', 15, 2)->default(0);
            $table->decimal('operational_cost', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);

            $table->string('vendor_name', 150)->nullable();
            $table->string('invoice_reference', 100)->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_costs');
    }
};
