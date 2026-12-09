<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Farmer;
use App\Models\Field;
use App\Models\FieldOfficer;
use App\Models\Harvest;
use App\Models\Season;
use App\Models\User;
use App\Models\Variety;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarehouseIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_district_and_farmer_isolation_across_roles(): void
    {
        $ambulu = District::create(['name' => 'Ambulu']);
        $wuluhan = District::create(['name' => 'Wuluhan']);

        $warehouseA = Warehouse::create(['code' => 'GDG-A', 'name' => 'Gudang A', 'district_id' => $ambulu->id]);
        $warehouseB = Warehouse::create(['code' => 'GDG-B', 'name' => 'Gudang B', 'district_id' => $wuluhan->id]);

        $season = Season::create(['name' => 'MT 2026', 'start_date' => '2026-05-01', 'end_date' => '2026-11-30', 'is_active' => true]);
        $varietyA = Variety::create(['warehouse_id' => $warehouseA->id, 'code' => 'BNO', 'name' => 'Besuki', 'duration_days' => 90, 'is_active' => true]);

        $operator = User::create(['name' => 'Op', 'email' => 'op@test.id', 'role' => 'admin_operator', 'status' => 'aktif']);
        $adminA = User::create(['warehouse_id' => $warehouseA->id, 'name' => 'Admin A', 'email' => 'a@test.id', 'role' => 'admin_gudang', 'status' => 'aktif']);
        $officerUserA = User::create(['warehouse_id' => $warehouseA->id, 'name' => 'Officer Ambulu', 'email' => 'pl@test.id', 'role' => 'petugas_lapangan', 'status' => 'aktif']);
        FieldOfficer::create(['warehouse_id' => $warehouseA->id, 'user_id' => $officerUserA->id, 'district_id' => $ambulu->id, 'employee_no' => 'PL-01']);

        $farmerUser1 = User::create(['warehouse_id' => $warehouseA->id, 'name' => 'Petani 1', 'email' => 'p1@test.id', 'role' => 'petani', 'status' => 'aktif']);

        $farmerA1 = Farmer::create([
            'warehouse_id' => $warehouseA->id,
            'user_id' => $farmerUser1->id,
            'district_id' => $ambulu->id,
            'code' => 'PTN-A1',
            'nik' => '3509011234560004',
            'full_name' => 'Petani Ambulu 1',
            'status' => 'aktif',
        ]);

        $farmerA2Wuluhan = Farmer::create([
            'warehouse_id' => $warehouseA->id,
            'user_id' => null,
            'district_id' => $wuluhan->id,
            'code' => 'PTN-A2',
            'full_name' => 'Petani Wuluhan A',
            'status' => 'aktif',
        ]);

        $farmerB = Farmer::create([
            'warehouse_id' => $warehouseB->id,
            'user_id' => null,
            'district_id' => $wuluhan->id,
            'code' => 'PTN-B1',
            'full_name' => 'Petani Gudang B',
            'status' => 'aktif',
        ]);

        $fieldA1 = Field::create([
            'warehouse_id' => $warehouseA->id,
            'farmer_id' => $farmerA1->id,
            'district_id' => $ambulu->id,
            'season_id' => $season->id,
            'variety_id' => $varietyA->id,
            'name' => 'Lahan Ambulu 1',
            'status' => 'disetujui',
        ]);

        $fieldA2 = Field::create([
            'warehouse_id' => $warehouseA->id,
            'farmer_id' => $farmerA2Wuluhan->id,
            'district_id' => $wuluhan->id,
            'season_id' => $season->id,
            'variety_id' => $varietyA->id,
            'name' => 'Lahan Wuluhan A',
            'status' => 'disetujui',
        ]);

        $harvestA1 = Harvest::create([
            'warehouse_id' => $warehouseA->id,
            'field_id' => $fieldA1->id,
            'season_id' => $season->id,
            'harvest_date' => '2026-08-01',
            'leaf_stage' => 'kaki',
            'weight_kg' => 120,
        ]);

        // Verify NIK encryption & masking
        $rawNik = DB::table('farmers')->where('id', $farmerA1->id)->value('nik');
        $this->assertNotEquals('3509011234560004', $rawNik);
        $this->assertEquals('350901******0004', $farmerA1->masked_nik);

        // Admin Operator sees all warehouses
        $this->actingAs($operator)->get(route('farmers.index'))
            ->assertOk()
            ->assertSee('Petani Ambulu 1')
            ->assertSee('Petani Gudang B');

        // Admin Gudang A is isolated to warehouse A
        $this->actingAs($adminA)->get(route('farmers.index'))
            ->assertOk()
            ->assertSee('Petani Ambulu 1')
            ->assertDontSee('Petani Gudang B');
        $this->actingAs($adminA)->get(route('farmers.show', $farmerB))->assertNotFound();

        // Petugas Lapangan Ambulu only sees Ambulu, not Wuluhan
        $this->actingAs($officerUserA)->get(route('fields.index'))
            ->assertOk()
            ->assertSee('Lahan Ambulu 1')
            ->assertDontSee('Lahan Wuluhan A');
        $this->actingAs($officerUserA)->get(route('fields.show', $fieldA2))->assertForbidden();

        // Petani only sees own data and is read-only
        $this->actingAs($farmerUser1)->get(route('fields.show', $fieldA1))->assertOk();
        $this->actingAs($farmerUser1)->get(route('harvests.show', $harvestA1))->assertOk();
        $this->actingAs($farmerUser1)->get(route('fields.show', $fieldA2))->assertForbidden();
        $this->actingAs($farmerUser1)->get(route('farmers.create'))->assertForbidden();
        $this->actingAs($farmerUser1)->get(route('harvests.create'))->assertForbidden();
    }

    public function test_unreadable_encrypted_nik_does_not_crash_farmers_listing(): void
    {
        $district = District::create(['name' => 'Ambulu']);
        $warehouse = Warehouse::create(['code' => 'GDG-X', 'name' => 'Gudang X', 'district_id' => $district->id]);
        $operator = User::create([
            'name' => 'Admin Operator',
            'email' => 'op-nik@simbako.id',
            'role' => 'admin_operator',
            'status' => 'aktif',
        ]);

        $farmerId = DB::table('farmers')->insertGetId([
            'warehouse_id' => $warehouse->id,
            'district_id' => $district->id,
            'code' => 'PTN-LEGACY-01',
            'full_name' => 'Petani Kunci Lama',
            'nik' => 'invalid-encrypted-payload-from-old-app-key',
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $farmer = Farmer::withoutGlobalScopes()->findOrFail($farmerId);
        $this->assertNull($farmer->masked_nik);

        $this->actingAs($operator)->get(route('farmers.index'))
            ->assertOk()
            ->assertSee('Petani Kunci Lama');
    }
}
