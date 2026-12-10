<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Farmer;
use App\Models\Field;
use App\Models\FieldOfficer;
use App\Models\Harvest;
use App\Models\Inspection;
use App\Models\PlantingSchedule;
use App\Models\Season;
use App\Models\User;
use App\Models\Variety;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoftDeletesSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_masters_and_related_entities_preserves_history_dashboard_pdf_and_excel(): void
    {
        $district = District::create(['name' => 'Ambulu Lama']);
        $activeDistrict = District::create(['name' => 'Kalisat Aktif']);

        $warehouse = Warehouse::create([
            'code' => 'GDG-OLD',
            'name' => 'Gudang Lama',
            'district_id' => $district->id,
        ]);

        $season = Season::create([
            'name' => 'MT Arsip 2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $variety = Variety::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'BNO-OLD',
            'name' => 'Besuki Lama',
            'duration_days' => 90,
            'is_active' => true,
        ]);

        $operator = User::create([
            'name' => 'Operator Pusat',
            'email' => 'op-sd@test.id',
            'role' => 'admin_operator',
            'status' => 'aktif',
        ]);

        $warehouseAdmin = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Admin Gudang',
            'email' => 'ag-sd@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);

        $officerUser = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petugas Lama',
            'email' => 'pl-sd@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'aktif',
        ]);

        FieldOfficer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $officerUser->id,
            'district_id' => $district->id,
            'employee_no' => 'PL-SD-01',
        ]);

        $farmerUser = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petani Historis',
            'email' => 'pt-sd@test.id',
            'role' => 'petani',
            'status' => 'aktif',
        ]);

        $farmer = Farmer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $farmerUser->id,
            'district_id' => $district->id,
            'code' => 'PTN-SD-01',
            'full_name' => 'Pak Slamet Arsip',
            'status' => 'aktif',
        ]);

        $field = Field::create([
            'warehouse_id' => $warehouse->id,
            'farmer_id' => $farmer->id,
            'district_id' => $district->id,
            'season_id' => $season->id,
            'variety_id' => $variety->id,
            'name' => 'Lahan Timur Arsip',
            'planting_date' => '2026-02-01',
            'status' => 'disetujui',
        ]);

        PlantingSchedule::create([
            'warehouse_id' => $warehouse->id,
            'field_id' => $field->id,
            'stage_name' => 'Penanaman Bibit',
            'sequence_order' => 1,
            'planned_date' => '2026-02-01',
            'status' => 'dijadwalkan',
        ]);

        $harvest = Harvest::create([
            'warehouse_id' => $warehouse->id,
            'field_id' => $field->id,
            'season_id' => $season->id,
            'harvest_date' => now()->toDateString(),
            'leaf_stage' => 'kaki',
            'weight_kg' => 150,
            'recorded_by' => $warehouseAdmin->id,
        ]);

        Inspection::create([
            'warehouse_id' => $warehouse->id,
            'harvest_id' => $harvest->id,
            'inspector_id' => $warehouseAdmin->id,
            'inspected_at' => now(),
            'tobacco_condition' => 'kering',
            'leaf_position' => 'wrapper',
            'grade' => 'A',
            'weight_kg' => 140,
            'moisture_pct' => 16.0,
            'leaf_integrity' => 92.0,
        ]);

        $archivableField = Field::create([
            'warehouse_id' => $warehouse->id,
            'farmer_id' => $farmer->id,
            'district_id' => $district->id,
            'season_id' => $season->id,
            'variety_id' => $variety->id,
            'name' => 'Lahan Arsip Tanpa Panen',
            'planting_date' => '2026-02-01',
            'status' => 'disetujui',
        ]);

        // Field with harvests cannot be deleted, while field without harvests is soft-deleted
        $this->actingAs($warehouseAdmin)->delete(route('fields.destroy', $field))->assertForbidden();
        $this->assertNotSoftDeleted('fields', ['id' => $field->id]);

        $this->actingAs($warehouseAdmin)->delete(route('fields.destroy', $archivableField))->assertRedirect(route('fields.index'));
        $this->actingAs($warehouseAdmin)->delete(route('farmers.destroy', $farmer))->assertRedirect(route('farmers.index'));
        $this->actingAs($warehouseAdmin)->delete(route('varieties.destroy', $variety))->assertRedirect(route('varieties.index'));

        $this->actingAs($operator)->delete(route('seasons.destroy', $season))->assertRedirect(route('seasons.index'));
        $this->actingAs($operator)->delete(route('warehouses.destroy', $warehouse))->assertRedirect(route('warehouses.index'));
        $this->actingAs($operator)->delete(route('districts.destroy', $district))->assertRedirect(route('districts.index'));

        $this->assertSoftDeleted('fields', ['id' => $archivableField->id]);
        $this->assertSoftDeleted('farmers', ['id' => $farmer->id]);
        $this->assertSoftDeleted('varieties', ['id' => $variety->id]);
        $this->assertSoftDeleted('seasons', ['id' => $season->id]);
        $this->assertSoftDeleted('warehouses', ['id' => $warehouse->id]);
        $this->assertSoftDeleted('districts', ['id' => $district->id]);

        // Dropdowns on create forms must NOT contain soft-deleted masters, and admin_gudang cannot access fields.create
        $this->actingAs($warehouseAdmin)->get(route('fields.create'))->assertForbidden();

        $activeOfficer = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petugas Aktif',
            'email' => 'pl-aktif-sd@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'aktif',
        ]);
        FieldOfficer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $activeOfficer->id,
            'district_id' => $activeDistrict->id,
            'employee_no' => 'EMP-SD-02',
            'phone' => '08123450002',
        ]);

        $this->actingAs($activeOfficer)->get(route('fields.create'))
            ->assertOk()
            ->assertDontSee('Pak Slamet Arsip')
            ->assertDontSee('Ambulu Lama')
            ->assertSee('Kalisat Aktif')
            ->assertDontSee('Besuki Lama')
            ->assertDontSee('MT Arsip 2026');

        $this->actingAs($warehouseAdmin)->get(route('harvests.create'))
            ->assertOk()
            ->assertDontSee('Lahan Arsip Tanpa Panen');

        // Dashboard, history, inspections, schedules, reports, PDF, and Excel still return 200 OK
        $this->actingAs($operator)->get(route('dashboard'))->assertOk()->assertSee('Pak Slamet Arsip');
        $this->actingAs($warehouseAdmin)->get(route('dashboard'))->assertOk()->assertSee('(Nonaktif)');
        $this->actingAs($warehouseAdmin)->get(route('harvests.index'))->assertOk()->assertSee('Pak Slamet Arsip')->assertSee('(Nonaktif)');
        $this->actingAs($warehouseAdmin)->get(route('harvests.show', $harvest))->assertOk()->assertSee('Lahan Timur Arsip')->assertSee('(Nonaktif)');
        $this->actingAs($warehouseAdmin)->get(route('inspections.index'))->assertOk()->assertSee('Pak Slamet Arsip');
        $this->actingAs($warehouseAdmin)->get(route('schedules.index'))->assertOk()->assertSee('Lahan Timur Arsip');
        $this->actingAs($warehouseAdmin)->get(route('reports.index'))->assertOk()->assertSee('Pak Slamet Arsip');
        $this->actingAs($warehouseAdmin)->get(route('reports.excel'))->assertOk();
        $this->actingAs($warehouseAdmin)->get(route('harvests.pdf', $harvest))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Petani & Petugas Lapangan still see their preserved history cleanly without error
        $this->actingAs($farmerUser)->get(route('harvests.index'))->assertOk()->assertSee($harvest->note_number);
        $this->actingAs($farmerUser)->get(route('harvests.pdf', $harvest))->assertOk();
        $this->actingAs($officerUser)->get(route('harvests.index'))->assertOk()->assertSee($harvest->note_number);
    }
}
