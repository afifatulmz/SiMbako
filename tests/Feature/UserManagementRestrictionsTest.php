<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Farmer;
use App\Models\Field;
use App\Models\FieldOfficer;
use App\Models\Harvest;
use App\Models\Inspection;
use App\Models\Season;
use App\Models\User;
use App\Models\Variety;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementRestrictionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_operator_can_only_manage_admin_gudang_and_verify_pending_users(): void
    {
        $district = District::create(['name' => 'Ambulu']);
        $warehouse = Warehouse::create([
            'code' => 'GD-USR-01',
            'name' => 'Gudang Ambulu',
            'address' => 'Jl. Ambulu',
            'district_id' => $district->id,
        ]);

        $operator = User::create([
            'name' => 'Operator Utama',
            'email' => 'op-main@test.id',
            'role' => 'admin_operator',
            'status' => 'aktif',
        ]);

        $warehouseAdmin = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Admin Gudang A',
            'email' => 'ag-a@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);

        $activeOfficer = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petugas Aktif A',
            'email' => 'pl-a@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'aktif',
        ]);

        $activeFarmerUser = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petani Aktif A',
            'email' => 'ptn-a@test.id',
            'role' => 'petani',
            'status' => 'aktif',
        ]);

        $pendingUser = User::create([
            'name' => 'Pendaftar Baru Google',
            'email' => 'pending-google@test.id',
            'role' => 'petani',
            'status' => 'menunggu_persetujuan',
        ]);

        // Halaman Admin Operator hanya menampilkan admin_gudang, tidak menampilkan pendaftar petani mandiri, petugas, maupun petani
        $this->actingAs($operator)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Admin Gudang A')
            ->assertDontSee('Pendaftar Baru Google')
            ->assertDontSee('Petugas Aktif A')
            ->assertDontSee('Petani Aktif A')
            ->assertDontSee('<option value="petugas_lapangan">Petugas Lapangan</option>', false)
            ->assertDontSee('<option value="petani">Petani Mitra</option>', false);

        $this->actingAs($operator)->post(route('users.store'), [
            'name' => 'Petugas Ilegal',
            'email' => 'pl-ilegal@test.id',
            'role' => 'petugas_lapangan',
            'warehouse_id' => $warehouse->id,
        ])->assertSessionHasErrors('role');

        $this->actingAs($operator)->post(route('users.store'), [
            'name' => 'Petani Ilegal',
            'email' => 'ptn-ilegal@test.id',
            'role' => 'petani',
            'warehouse_id' => $warehouse->id,
        ])->assertSessionHasErrors('role');

        $this->actingAs($operator)->post(route('users.store'), [
            'name' => 'Admin Gudang B',
            'email' => 'ag-b@test.id',
            'role' => 'admin_gudang',
            'warehouse_id' => $warehouse->id,
        ])->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'ag-b@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);

        // Admin Operator tidak memiliki aksi untuk memverifikasi pendaftar petani mandiri
        $this->actingAs($operator)->post(route('users.approve', $pendingUser), [
            'action' => 'approve',
            'role' => 'admin_gudang',
            'warehouse_id' => $warehouse->id,
        ])->assertForbidden();
        $this->assertSame('menunggu_persetujuan', $pendingUser->fresh()->status);

        $this->actingAs($operator)->post(route('users.approve', $activeOfficer), [
            'action' => 'deactivate',
        ])->assertForbidden();
        $this->actingAs($operator)->delete(route('users.destroy', $activeOfficer))->assertForbidden();

        $this->actingAs($operator)->post(route('users.approve', $activeFarmerUser), [
            'action' => 'deactivate',
        ])->assertForbidden();
        $this->actingAs($operator)->delete(route('users.destroy', $activeFarmerUser))->assertForbidden();

        $this->actingAs($operator)->post(route('users.approve', $operator), [
            'action' => 'deactivate',
        ])->assertForbidden();
        $this->actingAs($operator)->delete(route('users.destroy', $operator))->assertForbidden();

        $this->actingAs($operator)->post(route('users.approve', $warehouseAdmin), [
            'action' => 'approve',
            'role' => 'petugas_lapangan',
            'warehouse_id' => $warehouse->id,
        ])->assertSessionHasErrors('role');
    }

    public function test_admin_gudang_can_only_view_and_manage_field_officers_in_same_warehouse(): void
    {
        $district = District::create(['name' => 'Kalisat']);
        $warehouseA = Warehouse::create([
            'code' => 'GD-A',
            'name' => 'Gudang A',
            'address' => 'Jl. A',
            'district_id' => $district->id,
        ]);
        $warehouseB = Warehouse::create([
            'code' => 'GD-B',
            'name' => 'Gudang B',
            'address' => 'Jl. B',
            'district_id' => $district->id,
        ]);

        $adminA = User::create([
            'warehouse_id' => $warehouseA->id,
            'name' => 'Admin Gudang A',
            'email' => 'admin-a-usr@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);

        $officerA = User::create([
            'warehouse_id' => $warehouseA->id,
            'name' => 'Petugas Gudang A',
            'email' => 'pl-gudang-a@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'aktif',
        ]);
        FieldOfficer::create([
            'warehouse_id' => $warehouseA->id,
            'user_id' => $officerA->id,
            'district_id' => $district->id,
            'employee_no' => 'PL-A-01',
        ]);

        $farmerUserA = User::create([
            'warehouse_id' => $warehouseA->id,
            'name' => 'Petani Gudang A',
            'email' => 'ptn-gudang-a@test.id',
            'role' => 'petani',
            'status' => 'aktif',
        ]);

        $officerB = User::create([
            'warehouse_id' => $warehouseB->id,
            'name' => 'Petugas Gudang B',
            'email' => 'pl-gudang-b@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'aktif',
        ]);

        $pendingGlobal = User::create([
            'name' => 'Pending Tanpa Gudang',
            'email' => 'pending-nogdg@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'menunggu_persetujuan',
        ]);

        $this->actingAs($adminA)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Petugas Gudang A')
            ->assertDontSee('Petani Gudang A')
            ->assertDontSee('Petugas Gudang B')
            ->assertDontSee('Pending Tanpa Gudang')
            ->assertDontSee('<option value="petani">Petani Mitra</option>', false)
            ->assertDontSee('<option value="admin_gudang">Admin Gudang</option>', false);

        $this->actingAs($adminA)->post(route('users.store'), [
            'name' => 'Petani Baru',
            'email' => 'ptn-baru@test.id',
            'role' => 'petani',
            'district_id' => $district->id,
        ])->assertSessionHasErrors('role');

        $this->actingAs($adminA)->post(route('users.store'), [
            'name' => 'Admin Baru',
            'email' => 'ag-baru@test.id',
            'role' => 'admin_gudang',
            'district_id' => $district->id,
        ])->assertSessionHasErrors('role');

        $this->actingAs($adminA)->post(route('users.store'), [
            'name' => 'Petugas Lintas Gudang',
            'email' => 'pl-lintas@test.id',
            'role' => 'petugas_lapangan',
            'warehouse_id' => $warehouseB->id,
            'district_id' => $district->id,
        ])->assertForbidden();

        $this->actingAs($adminA)->post(route('users.store'), [
            'name' => 'Petugas Gudang A 2',
            'email' => 'pl-gudang-a2@test.id',
            'role' => 'petugas_lapangan',
            'district_id' => $district->id,
        ])->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'pl-gudang-a2@test.id',
            'warehouse_id' => $warehouseA->id,
            'role' => 'petugas_lapangan',
        ]);

        $this->actingAs($adminA)->post(route('users.approve', $farmerUserA), ['action' => 'deactivate'])->assertForbidden();
        $this->actingAs($adminA)->delete(route('users.destroy', $farmerUserA))->assertForbidden();

        $this->actingAs($adminA)->post(route('users.approve', $officerB), ['action' => 'deactivate'])->assertForbidden();
        $this->actingAs($adminA)->delete(route('users.destroy', $officerB))->assertForbidden();

        $this->actingAs($adminA)->post(route('users.approve', $pendingGlobal), ['action' => 'approve'])->assertForbidden();

        $this->actingAs($adminA)->post(route('users.approve', $adminA), ['action' => 'deactivate'])->assertForbidden();
        $this->actingAs($adminA)->delete(route('users.destroy', $adminA))->assertForbidden();

        $this->actingAs($adminA)->post(route('users.approve', $officerA), ['action' => 'deactivate'])->assertRedirect(route('users.index'));
        $this->assertSame('nonaktif', $officerA->fresh()->status);

        $this->actingAs($adminA)->delete(route('users.destroy', $officerA))->assertRedirect(route('users.index'));
        $this->assertSoftDeleted('users', ['id' => $officerA->id]);
    }

    public function test_soft_deleting_user_preserves_recorder_inspector_and_verifier_history(): void
    {
        $district = District::create(['name' => 'Mayang']);
        $warehouse = Warehouse::create([
            'code' => 'GD-MYG-HIS',
            'name' => 'Gudang Mayang',
            'address' => 'Jl. Mayang',
            'district_id' => $district->id,
        ]);
        $season = Season::create([
            'name' => 'MT 2026 History',
            'start_date' => '2026-04-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);
        $variety = Variety::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'TBN-HIS',
            'name' => 'TBN History',
            'duration_days' => 95,
            'is_active' => true,
        ]);

        $operator = User::create([
            'name' => 'Operator Arsip',
            'email' => 'op-arsip@test.id',
            'role' => 'admin_operator',
            'status' => 'aktif',
        ]);
        $formerAdmin = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Admin Lama Pak Budi',
            'email' => 'admin-lama@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);
        $activeAdmin = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Admin Pengganti',
            'email' => 'admin-baru@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);

        $farmer = Farmer::create([
            'warehouse_id' => $warehouse->id,
            'district_id' => $district->id,
            'code' => 'PTN-HIS-01',
            'full_name' => 'Petani Histori',
            'status' => 'aktif',
        ]);
        $field = Field::create([
            'warehouse_id' => $warehouse->id,
            'farmer_id' => $farmer->id,
            'district_id' => $district->id,
            'season_id' => $season->id,
            'variety_id' => $variety->id,
            'name' => 'Lahan Histori',
            'status' => 'disetujui',
            'verified_by' => $formerAdmin->id,
            'verified_at' => now(),
        ]);
        $harvest = Harvest::create([
            'warehouse_id' => $warehouse->id,
            'field_id' => $field->id,
            'season_id' => $season->id,
            'harvest_date' => '2026-07-10',
            'leaf_stage' => 'tengah',
            'weight_kg' => 150,
            'recorded_by' => $formerAdmin->id,
        ]);
        $inspection = Inspection::create([
            'warehouse_id' => $warehouse->id,
            'harvest_id' => $harvest->id,
            'inspector_id' => $formerAdmin->id,
            'inspected_at' => now(),
            'tobacco_condition' => 'kering',
            'leaf_position' => 'wrapper',
            'grade' => 'A',
            'weight_kg' => 140,
            'moisture_pct' => 16.5,
            'leaf_integrity' => 92,
            'color' => 'Coklat Muda',
        ]);

        $this->actingAs($operator)->delete(route('users.destroy', $formerAdmin))
            ->assertRedirect(route('users.index'));
        $this->assertSoftDeleted('users', ['id' => $formerAdmin->id]);

        $this->assertSame('Admin Lama Pak Budi', $field->fresh()->verifier?->name);
        $this->assertSame('Admin Lama Pak Budi', $harvest->fresh()->recorder?->name);
        $this->assertSame('Admin Lama Pak Budi', $inspection->fresh()->inspector?->name);

        $this->actingAs($activeAdmin)->get(route('inspections.index'))
            ->assertOk()
            ->assertSee('Admin Lama Pak Budi')
            ->assertSee('(Nonaktif)');
        $this->actingAs($activeAdmin)->get(route('harvests.show', $harvest))->assertOk();
        $this->actingAs($activeAdmin)->get(route('fields.show', $field))->assertOk();
        $this->actingAs($activeAdmin)->get(route('reports.index'))->assertOk();
    }
}
