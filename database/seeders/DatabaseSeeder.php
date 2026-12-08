<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            UserAddressSeeder::class,
            ReportPrioritySeeder::class,
            LocationSeeder::class,
            AreaZoneSeeder::class,
            BuildingSeeder::class,
            RoomSeeder::class,
            FacilityCategorySeeder::class,
            DamageCategorySeeder::class,
            FacilitySeeder::class,
            MaintenanceScheduleSeeder::class,
            MaintenanceOfficerSeeder::class,
            ReportSeeder::class,
            ReportEvidenceSeeder::class,
            ReportDiscussionSeeder::class,
            AssignmentSeeder::class,
            SlaLogSeeder::class,
            RepairSeeder::class,
            RepairMaterialSeeder::class,
            RepairCostSeeder::class,
            FeedbackSeeder::class,
            AnnouncementSeeder::class,
            MaintenanceCampaignSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
