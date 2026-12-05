<?php

use App\Models\Facility;
use App\Services\Facility\Facilities\FacilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

it('tidak membocorkan hasil pencarian melewati filter kondisi', function () {
    Facility::factory()->create(['name' => 'Pompa Air', 'condition' => 'good']);
    $broken = Facility::factory()->create(['name' => 'Pompa Cadangan', 'condition' => 'out_of_order']);

    $result = (new FacilityService)->getPaginatedList(['search' => 'Pompa', 'condition' => 'out_of_order']);

    expect($result->pluck('id')->all())->toBe([$broken->id]);
});

it('menyaring berdasarkan gedung, kategori, dan status nonaktif', function () {
    $target = Facility::factory()->create(['is_active' => false]);
    Facility::factory()->create();

    $result = (new FacilityService)->getPaginatedList([
        'building_id' => $target->building_id,
        'facility_category_id' => $target->facility_category_id,
        'is_active' => '0',
    ]);

    expect($result->pluck('id')->all())->toBe([$target->id]);
});
