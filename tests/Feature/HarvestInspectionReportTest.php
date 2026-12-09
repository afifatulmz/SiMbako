<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Farmer;
use App\Models\Field;
use App\Models\GradeStandard;
use App\Models\Harvest;
use App\Models\Season;
use App\Models\User;
use App\Models\Variety;
use App\Models\Warehouse;
use App\Services\GradeRecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HarvestInspectionReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_harvest_multi_item_inspection_grade_recommendation_pdf_and_excel(): void
    {
        $district = District::create(['name' => 'Mayang']);
        $warehouse = Warehouse::create(['code' => 'GDG-MYG', 'name' => 'Gudang Mayang', 'district_id' => $district->id]);
        $season = Season::create(['name' => 'MT 2026', 'start_date' => '2026-05-01', 'end_date' => '2026-11-30', 'is_active' => true]);
        $variety = Variety::create(['warehouse_id' => $warehouse->id, 'code' => 'VO', 'name' => 'Casturi', 'duration_days' => 85, 'is_active' => true]);

        GradeStandard::create([
            'warehouse_id' => $warehouse->id,
            'leaf_position' => 'wrapper',
            'grade' => 'A',
            'min_moisture' => 14,
            'max_moisture' => 18,
            'min_integrity' => 90,
            'is_active' => true,
        ]);
        GradeStandard::create([
            'warehouse_id' => $warehouse->id,
            'leaf_position' => 'wrapper',
            'grade' => 'B',
            'min_moisture' => 12,
            'max_moisture' => 20,
            'min_integrity' => 75,
            'is_active' => true,
        ]);

        $admin = User::create(['warehouse_id' => $warehouse->id, 'name' => 'Admin Gudang', 'email' => 'am@test.id', 'role' => 'admin_gudang', 'status' => 'aktif']);
        $farmerUser = User::create(['warehouse_id' => $warehouse->id, 'name' => 'Petani Mayang', 'email' => 'pm@test.id', 'role' => 'petani', 'status' => 'aktif']);

        $farmer = Farmer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $farmerUser->id,
            'district_id' => $district->id,
            'code' => 'PTN-MYG-1',
            'full_name' => 'Petani Mayang',
            'status' => 'aktif',
        ]);

        $field = Field::create([
            'warehouse_id' => $warehouse->id,
            'farmer_id' => $farmer->id,
            'district_id' => $district->id,
            'season_id' => $season->id,
            'variety_id' => $variety->id,
            'name' => 'Lahan Mayang 1',
            'status' => 'disetujui',
        ]);

        $this->actingAs($admin)
            ->post(route('harvests.store'), [
                'field_id' => $field->id,
                'season_id' => $season->id,
                'harvest_date' => '2026-08-15',
                'leaf_stage' => 'tengah',
                'weight_kg' => 100,
            ])
            ->assertRedirect();

        $harvest = Harvest::firstOrFail();
        $this->assertMatchesRegularExpression('/^NT-202608-\d{4}$/', $harvest->note_number);

        $recommender = app(GradeRecommendationService::class);
        $this->assertSame('A', $recommender->recommend($warehouse->id, 'wrapper', 16.0, 92.0));
        $this->assertSame('B', $recommender->recommend($warehouse->id, 'wrapper', 19.0, 80.0));

        $this->actingAs($admin)
            ->post(route('inspections.store'), [
                'harvest_id' => $harvest->id,
                'inspected_at' => '2026-08-16 10:00',
                'items' => [
                    [
                        'tobacco_condition' => 'kering',
                        'leaf_position' => 'wrapper',
                        'grade' => 'auto',
                        'weight_kg' => 60,
                        'moisture_pct' => 16.0,
                        'leaf_integrity' => 92.0,
                    ],
                    [
                        'tobacco_condition' => 'kering',
                        'leaf_position' => 'wrapper',
                        'grade' => 'B',
                        'weight_kg' => 35,
                        'moisture_pct' => 19.0,
                        'leaf_integrity' => 80.0,
                    ],
                ],
            ])
            ->assertRedirect(route('harvests.show', $harvest));

        $harvest->refresh();
        $this->assertEquals(95.0, $harvest->sortedWeight());
        $this->assertEquals(5.0, $harvest->weightVariance());

        // PDF accessible by admin_gudang and owning petani
        $this->actingAs($admin)->get(route('harvests.pdf', $harvest))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($farmerUser)->get(route('harvests.pdf', $harvest))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Excel export & /reports index accessible by admin_gudang, forbidden for petani
        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
        $this->actingAs($admin)->get(route('reports.excel'))->assertOk();
        $this->actingAs($farmerUser)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($farmerUser)->get(route('reports.excel'))->assertForbidden();
    }

    public function test_harvest_cannot_be_recorded_for_unapproved_field(): void
    {
        $district = District::create(['name' => 'Mayang']);
        $warehouse = Warehouse::create(['code' => 'GDG-M2', 'name' => 'Gudang M2', 'district_id' => $district->id]);
        $admin = User::create(['warehouse_id' => $warehouse->id, 'name' => 'Admin M2', 'email' => 'am2@test.id', 'role' => 'admin_gudang', 'status' => 'aktif']);
        $farmer = Farmer::create(['warehouse_id' => $warehouse->id, 'district_id' => $district->id, 'code' => 'PTN-M2-1', 'full_name' => 'Petani M2', 'status' => 'aktif']);
        $pendingField = Field::create(['warehouse_id' => $warehouse->id, 'farmer_id' => $farmer->id, 'district_id' => $district->id, 'name' => 'Lahan Pending', 'status' => 'menunggu_verifikasi']);

        $this->actingAs($admin)
            ->post(route('harvests.store'), [
                'field_id' => $pendingField->id,
                'harvest_date' => '2026-08-15',
                'leaf_stage' => 'kaki',
                'weight_kg' => 50,
            ])
            ->assertSessionHasErrors('field_id');

        $this->assertDatabaseCount('harvests', 0);
    }

    public function test_grade_standard_accepts_max_moisture_when_min_moisture_is_empty(): void
    {
        $district = District::create(['name' => 'Mayang']);
        $warehouse = Warehouse::create(['code' => 'GDG-M3', 'name' => 'Gudang M3', 'district_id' => $district->id]);
        $admin = User::create(['warehouse_id' => $warehouse->id, 'name' => 'Admin M3', 'email' => 'am3@test.id', 'role' => 'admin_gudang', 'status' => 'aktif']);

        $this->actingAs($admin)
            ->post(route('grade-standards.store'), [
                'leaf_position' => 'filler',
                'grade' => 'C',
                'min_moisture' => null,
                'max_moisture' => 24,
                'min_integrity' => 50,
            ])
            ->assertRedirect(route('grade-standards.index'));

        $this->assertDatabaseHas('grade_standards', [
            'warehouse_id' => $warehouse->id,
            'leaf_position' => 'filler',
            'grade' => 'C',
            'max_moisture' => 24,
        ]);
    }
}
