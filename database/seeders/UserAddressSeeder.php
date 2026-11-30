<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Seeder;

class UserAddressSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $addressesByEmail = [
            'admin@monifas.id' => [
                [
                    'label' => 'Kantor Pusat',
                    'building_or_unit' => 'Gedung Rektorat Lt. 2',
                    'address_detail' => 'Jl. Kampus Raya No. 1, Ruang Operasional TI, Jakarta Selatan',
                    'contact_phone' => '081234567001',
                    'postal_code' => '12345',
                    'is_primary' => true,
                ],
            ],
            'user@monifas.id' => [
                [
                    'label' => 'Unit Kerja',
                    'building_or_unit' => 'Gedung Kuliah A Lt. 1',
                    'address_detail' => 'Jl. Kampus Raya No. 1, Blok A, Jakarta Selatan',
                    'contact_phone' => '081234567002',
                    'postal_code' => '12345',
                    'is_primary' => true,
                ],
                [
                    'label' => 'Domisili',
                    'building_or_unit' => 'Apartemen Melati Unit 12B',
                    'address_detail' => 'Jl. Kebagusan Raya No. 18, Jakarta Selatan',
                    'contact_phone' => '081234567002',
                    'postal_code' => '12520',
                    'is_primary' => false,
                ],
            ],
            'user2@monifas.id' => [
                [
                    'label' => 'Lab Praktikum',
                    'building_or_unit' => 'Gedung Laboratorium Terpadu',
                    'address_detail' => 'Jl. Kampus Raya No. 1, Blok Lab, Jakarta Selatan',
                    'contact_phone' => '081234567006',
                    'postal_code' => '12345',
                    'is_primary' => true,
                ],
            ],
            'technician@monifas.id' => [
                [
                    'label' => 'Pos Teknisi Kampus A',
                    'building_or_unit' => 'Workshop Pemeliharaan Lt. 1',
                    'address_detail' => 'Jl. Kampus Raya No. 1, Area Utilitas, Jakarta Selatan',
                    'contact_phone' => '081234567003',
                    'postal_code' => '12345',
                    'is_primary' => true,
                ],
            ],
            'supervisor@monifas.id' => [
                [
                    'label' => 'Kantor Penyelia',
                    'building_or_unit' => 'Gedung Rektorat Lt. 1',
                    'address_detail' => 'Jl. Kampus Raya No. 1, Divisi Sarana & Prasarana, Jakarta Selatan',
                    'contact_phone' => '081234567004',
                    'postal_code' => '12345',
                    'is_primary' => true,
                ],
            ],
        ];

        foreach ($addressesByEmail as $email => $addresses) {
            $user = User::where('email', $email)->first();

            if (! $user) {
                continue;
            }

            foreach ($addresses as $addressData) {
                UserAddress::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'label' => $addressData['label'],
                    ],
                    $addressData
                );
            }
        }
    }
}
