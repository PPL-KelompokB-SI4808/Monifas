
<?php

use App\Services\Repair\costs\RepairCostService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Schema::dropIfExists('repair_costs');
    Schema::dropIfExists('repairs');
    Schema::dropIfExists('reports');
    Schema::dropIfExists('buildings');

    Schema::create('buildings', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });

    Schema::create('reports', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('building_id');
    });

    Schema::create('repairs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('report_id')->nullable();
    });

    Schema::create('repair_costs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('repair_id');
        $table->decimal('material_cost', 15, 2)->default(0);
        $table->decimal('vendor_service_cost', 15, 2)->default(0);
        $table->decimal('operational_cost', 15, 2)->default(0);
        $table->decimal('total_cost', 15, 2)->default(0);
    });
});

test('it calculates repair cost total correctly', function () {
    $service = app(RepairCostService::class);

    $total = $service->calculateTotal(50000, 100000, 25000);

    expect($total)->toBe(175000.0);
});

test('it calculates grand total of all repair costs', function () {
    DB::table('repair_costs')->insert([
        [
            'repair_id' => 1,
            'material_cost' => 50000,
            'vendor_service_cost' => 100000,
            'operational_cost' => 25000,
            'total_cost' => 175000,
        ],
        [
            'repair_id' => 2,
            'material_cost' => 30000,
            'vendor_service_cost' => 50000,
            'operational_cost' => 20000,
            'total_cost' => 100000,
        ],
    ]);

    $total = app(RepairCostService::class)->calculateGrandTotal();

    expect($total)->toBe(275000.0);
});

test('it creates recap by expense component', function () {
    DB::table('repair_costs')->insert([
        [
            'repair_id' => 1,
            'material_cost' => 50000,
            'vendor_service_cost' => 100000,
            'operational_cost' => 25000,
            'total_cost' => 175000,
        ],
        [
            'repair_id' => 2,
            'material_cost' => 30000,
            'vendor_service_cost' => 50000,
            'operational_cost' => 20000,
            'total_cost' => 100000,
        ],
    ]);

    $recap = app(RepairCostService::class)->getRecapByComponent();

    expect($recap['material'])->toBe(80000.0)
        ->and($recap['vendor_service'])->toBe(150000.0)
        ->and($recap['operational'])->toBe(45000.0);
});

test('it creates recap by building', function () {
    DB::table('buildings')->insert([
        ['id' => 1, 'name' => 'Gedung A'],
        ['id' => 2, 'name' => 'Gedung B'],
    ]);

    DB::table('reports')->insert([
        ['id' => 1, 'building_id' => 1],
        ['id' => 2, 'building_id' => 2],
    ]);

    DB::table('repairs')->insert([
        ['id' => 1, 'report_id' => 1],
        ['id' => 2, 'report_id' => 2],
    ]);

    DB::table('repair_costs')->insert([
        [
            'repair_id' => 1,
            'material_cost' => 50000,
            'vendor_service_cost' => 100000,
            'operational_cost' => 25000,
            'total_cost' => 175000,
        ],
        [
            'repair_id' => 2,
            'material_cost' => 30000,
            'vendor_service_cost' => 50000,
            'operational_cost' => 20000,
            'total_cost' => 100000,
        ],
    ]);

    $recap = app(RepairCostService::class)->getRecapByBuilding();

    expect($recap)->toHaveCount(2)
        ->and((float) $recap[0]->total_cost)->toBe(175000.0)
        ->and((float) $recap[1]->total_cost)->toBe(100000.0);
});
