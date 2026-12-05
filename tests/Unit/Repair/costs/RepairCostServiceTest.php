
<?php

use App\Models\Repair;
use App\Services\Repair\costs\RepairCostService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Schema::create('reports', function (Blueprint $table) {
        $table->id();
        $table->string('status', 30);
        $table->timestamps();
    });

    Schema::create('repairs', function (Blueprint $table) {
        $table->id();
        $table->foreignId('report_id')->nullable();
        $table->timestamps();
    });
});

test('repair cost service dapat dibuat melalui dependency injection Laravel', function () {
    $service = app(RepairCostService::class);

    expect($service)->toBeInstanceOf(RepairCostService::class);
});

test('it calculates total repair cost correctly', function () {
    $service = app(RepairCostService::class);

    $total = $service->calculateTotal(50000, 100000, 25000);

    expect($total)->toBe(175000.0);
});

test('it calculates total repair cost with decimal values', function () {
    $service = app(RepairCostService::class);

    $total = $service->calculateTotal(10000.50, 20000.25, 5000.25);

    expect($total)->toBe(35001.0);
});

test('it calculates zero when all repair cost components are zero', function () {
    $service = app(RepairCostService::class);

    $total = $service->calculateTotal(0, 0, 0);

    expect($total)->toBe(0.0);
});

test('it prevents storing repair costs when report is completed', function () {
    $reportId = DB::table('reports')->insertGetId([
        'status' => 'completed',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $repair = Repair::create([
        'report_id' => $reportId,
    ]);

    expect(fn () => app(RepairCostService::class)->store([
        'repair_id' => $repair->id,
    ]))->toThrow(ValidationException::class);
});

test('it prevents storing repair costs when report is rejected', function () {
    $reportId = DB::table('reports')->insertGetId([
        'status' => 'rejected',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $repair = Repair::create([
        'report_id' => $reportId,
    ]);

    expect(fn () => app(RepairCostService::class)->store([
        'repair_id' => $repair->id,
    ]))->toThrow(ValidationException::class);
});
