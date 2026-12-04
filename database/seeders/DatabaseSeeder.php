<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Farmer;
use App\Models\Field;
use App\Models\FieldOfficer;
use App\Models\GradeStandard;
use App\Models\Harvest;
use App\Models\Inspection;
use App\Models\Season;
use App\Models\StatusLog;
use App\Models\User;
use App\Models\Variety;
use App\Models\Warehouse;
use App\Services\PlantingScheduleGenerator;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $districts = collect(['Ambulu', 'Wuluhan', 'Kalisat', 'Mayang'])
            ->mapWithKeys(fn (string $name) => [
                $name => District::firstOrCreate(['name' => $name]),
            ]);

        $warehouse = Warehouse::firstOrCreate(
            ['code' => 'GDG-JBR-01'],
            [
                'name' => 'Gudang Mitra Ambulu Jember',
                'district_id' => $districts['Ambulu']->id,
                'phone' => '0331-881234',
                'address' => 'Jl. Raya Ambulu No. 45, Kabupaten Jember',
            ]
        );

        $season = Season::firstOrCreate(
            ['name' => 'Musim Tanam 2026/2027'],
            [
                'start_date' => '2026-05-01',
                'end_date' => '2026-11-30',
                'is_active' => true,
            ]
        );

        $varieties = [
            [
                'code' => 'BNO',
                'name' => 'Tembakau Besuki Na-Oogst',
                'characteristics' => 'Daun tipis, elastis, aroma khas cerutu kualitas ekspor (wrapper & binder).',
                'duration_days' => 90,
                'ideal_conditions' => 'Dataran rendah hingga sedang, tanah aluvial gembur, curah hujan teratur.',
            ],
            [
                'code' => 'VO',
                'name' => 'Tembakau Voor-Oogst (Casturi)',
                'characteristics' => 'Daun sedang hingga tebal, warna kuning keemasan saat pengeringan.',
                'duration_days' => 85,
                'ideal_conditions' => 'Musim kemarau dengan irigasi terkontrol, sinar matahari penuh.',
            ],
            [
                'code' => 'TBN',
                'name' => 'Tembakau Bawah Naungan',
                'characteristics' => 'Daun sangat halus dan lebar untuk pembungkus cerutu premium.',
                'duration_days' => 100,
                'ideal_conditions' => 'Naungan paranet, kelembaban stabil, drainase baik.',
            ],
        ];

        $varietyModels = [];
        foreach ($varieties as $item) {
            $varietyModels[$item['code']] = Variety::firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'code' => $item['code']],
                [...$item, 'is_active' => true]
            );
        }

        $gradeDefinitions = [
            'A' => ['min_m' => 14.0, 'max_m' => 18.0, 'min_i' => 90.0, 'color' => 'Coklat muda merata', 'price' => 85000],
            'B' => ['min_m' => 12.0, 'max_m' => 20.0, 'min_i' => 75.0, 'color' => 'Coklat kekuningan', 'price' => 62000],
            'C' => ['min_m' => 10.0, 'max_m' => 24.0, 'min_i' => 50.0, 'color' => 'Variatif / bercak ringan', 'price' => 40000],
        ];

        foreach (['wrapper', 'binder', 'filler'] as $position) {
            $multiplier = match ($position) {
                'wrapper' => 1.25,
                'binder' => 1.00,
                'filler' => 0.80,
            };

            foreach ($gradeDefinitions as $grade => $spec) {
                GradeStandard::firstOrCreate(
                    [
                        'warehouse_id' => $warehouse->id,
                        'leaf_position' => $position,
                        'grade' => $grade,
                    ],
                    [
                        'min_moisture' => $spec['min_m'],
                        'max_moisture' => $spec['max_m'],
                        'min_integrity' => $spec['min_i'],
                        'color_criteria' => $spec['color'],
                        'reference_price_per_kg' => round($spec['price'] * $multiplier, -2),
                        'description' => 'Standar '.$position.' Grade '.$grade,
                        'is_active' => true,
                    ]
                );
            }
        }

        $operator = User::firstOrCreate(
            ['email' => 'operator@simbako.id'],
            [
                'name' => 'Admin Operator Pusat',
                'password' => 'password',
                'role' => 'admin_operator',
                'status' => 'aktif',
                'email_verified_at' => now(),
            ]
        );

        $warehouseAdmin = User::firstOrCreate(
            ['email' => 'gudang@simbako.id'],
            [
                'warehouse_id' => $warehouse->id,
                'name' => 'Admin Gudang Ambulu',
                'password' => 'password',
                'role' => 'admin_gudang',
                'status' => 'aktif',
                'created_by' => $operator->id,
                'approved_by' => $operator->id,
                'email_verified_at' => now(),
            ]
        );

        $officerUser = User::firstOrCreate(
            ['email' => 'petugas@simbako.id'],
            [
                'warehouse_id' => $warehouse->id,
                'name' => 'Budi Santoso (Petugas Ambulu)',
                'password' => 'password',
                'phone' => '081234567890',
                'role' => 'petugas_lapangan',
                'status' => 'aktif',
                'created_by' => $warehouseAdmin->id,
                'approved_by' => $warehouseAdmin->id,
                'email_verified_at' => now(),
            ]
        );

        $officer = FieldOfficer::firstOrCreate(
            ['user_id' => $officerUser->id],
            [
                'warehouse_id' => $warehouse->id,
                'district_id' => $districts['Ambulu']->id,
                'employee_no' => 'PL-JBR-001',
                'phone' => '081234567890',
            ]
        );

        $farmerUser = User::firstOrCreate(
            ['email' => 'petani@simbako.id'],
            [
                'warehouse_id' => $warehouse->id,
                'name' => 'Slamet Riyadi',
                'password' => 'password',
                'phone' => '082345678901',
                'role' => 'petani',
                'status' => 'aktif',
                'created_by' => $warehouseAdmin->id,
                'approved_by' => $warehouseAdmin->id,
                'email_verified_at' => now(),
            ]
        );

        $linkedFarmer = Farmer::firstOrCreate(
            ['code' => 'PTN-202612-0001'],
            [
                'warehouse_id' => $warehouse->id,
                'user_id' => $farmerUser->id,
                'district_id' => $districts['Ambulu']->id,
                'nik' => '3509011204850004',
                'full_name' => 'Slamet Riyadi',
                'email' => 'petani@simbako.id',
                'phone' => '082345678901',
                'address' => 'Dusun Krajan, Kec. Ambulu, Kab. Jember',
                'status' => 'aktif',
            ]
        );

        Farmer::firstOrCreate(
            ['code' => 'PTN-202612-0002'],
            [
                'warehouse_id' => $warehouse->id,
                'user_id' => null,
                'district_id' => $districts['Ambulu']->id,
                'nik' => '3509022205900008',
                'full_name' => 'Hendra Wijaya (Belum Tertaut)',
                'email' => 'petani.baru@gmail.com',
                'phone' => '085234567892',
                'address' => 'Desa Sabrang, Kec. Ambulu, Kab. Jember',
                'status' => 'aktif',
            ]
        );

        $field = Field::firstOrCreate(
            ['warehouse_id' => $warehouse->id, 'farmer_id' => $linkedFarmer->id, 'name' => 'Blok Timur Ambulu'],
            [
                'district_id' => $districts['Ambulu']->id,
                'season_id' => $season->id,
                'variety_id' => $varietyModels['BNO']->id,
                'soil_type' => 'Aluvial gembur',
                'area_ha' => 1.25,
                'latitude' => -8.34890000,
                'longitude' => 113.60540000,
                'planting_date' => now()->subDays(45)->toDateString(),
                'status' => 'disetujui',
                'verified_by' => $warehouseAdmin->id,
                'verified_at' => now()->subDays(50),
            ]
        );

        StatusLog::firstOrCreate(
            [
                'loggable_type' => $field->getMorphClass(),
                'loggable_id' => $field->id,
                'status' => 'disetujui',
            ],
            [
                'note' => 'Lahan diverifikasi oleh Admin Gudang',
                'user_id' => $warehouseAdmin->id,
                'created_at' => now()->subDays(50),
            ]
        );

        app(PlantingScheduleGenerator::class)->generateForField($field->load('variety'));

        if (! Harvest::where('field_id', $field->id)->exists()) {
            $harvest = Harvest::create([
                'warehouse_id' => $warehouse->id,
                'field_id' => $field->id,
                'season_id' => $season->id,
                'harvest_date' => now()->subDays(2)->toDateString(),
                'leaf_stage' => 'kaki',
                'weight_kg' => 250.00,
                'notes' => 'Petikan awal daun kaki kondisi sehat',
                'recorded_by' => $warehouseAdmin->id,
            ]);

            Inspection::create([
                'warehouse_id' => $warehouse->id,
                'harvest_id' => $harvest->id,
                'officer_id' => $officer->id,
                'inspector_id' => $warehouseAdmin->id,
                'inspected_at' => now()->subDay(),
                'tobacco_condition' => 'kering',
                'leaf_position' => 'wrapper',
                'grade' => 'A',
                'weight_kg' => 150.00,
                'moisture_pct' => 16.00,
                'leaf_integrity' => 93.50,
                'color' => 'Coklat muda merata',
                'notes' => 'Kualitas ekspor prima',
            ]);

            Inspection::create([
                'warehouse_id' => $warehouse->id,
                'harvest_id' => $harvest->id,
                'officer_id' => $officer->id,
                'inspector_id' => $warehouseAdmin->id,
                'inspected_at' => now()->subDay(),
                'tobacco_condition' => 'kering',
                'leaf_position' => 'binder',
                'grade' => 'B',
                'weight_kg' => 92.00,
                'moisture_pct' => 17.50,
                'leaf_integrity' => 82.00,
                'color' => 'Coklat kekuningan',
                'notes' => 'Susut pengeringan 8 kg',
            ]);
        }
    }
}
