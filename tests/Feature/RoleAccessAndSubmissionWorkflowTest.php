<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Farmer;
use App\Models\Field;
use App\Models\FieldOfficer;
use App\Models\Harvest;
use App\Models\PlantingSchedule;
use App\Models\Season;
use App\Models\User;
use App\Models\Variety;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessAndSubmissionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_role_specific_quick_actions(): void
    {
        $district = District::create(['name' => 'Ambulu']);
        $warehouse = Warehouse::create([
            'code' => 'GD-AMB-01',
            'name' => 'Gudang Ambulu',
            'address' => 'Jl. Raya Ambulu',
            'district_id' => $district->id,
        ]);

        $operator = User::create([
            'name' => 'Operator Pusat',
            'email' => 'op-rbac@test.id',
            'role' => 'admin_operator',
            'status' => 'aktif',
        ]);

        $warehouseAdmin = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Admin Gudang',
            'email' => 'ag-rbac@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);

        $officerUser = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petugas Lapangan',
            'email' => 'pl-rbac@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'aktif',
        ]);

        FieldOfficer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $officerUser->id,
            'district_id' => $district->id,
            'employee_no' => 'PL-RBAC-01',
            'phone' => '081234567890',
        ]);

        $farmerUser = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petani RBAC',
            'email' => 'ptn-rbac@test.id',
            'role' => 'petani',
            'status' => 'aktif',
        ]);
        Farmer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $farmerUser->id,
            'district_id' => $district->id,
            'code' => 'PTN-RBAC-01',
            'full_name' => 'Petani RBAC',
            'status' => 'aktif',
        ]);

        // Petugas Lapangan: shortcut lengkap & tetap persisten setelah dikunjungi ulang
        $this->actingAs($officerUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('+ Daftarkan Petani Mitra')
            ->assertSee('+ Daftarkan Plot Lahan')
            ->assertSee('Catat Realisasi Jadwal')
            ->assertDontSee('Verifikasi Petani &amp; Lahan', false)
            ->assertDontSee('+ Setoran Panen')
            ->assertDontSee('Input Grading Mutu')
            ->assertDontSee('Master Gudang');

        foreach ([route('farmers.create'), route('fields.create'), route('schedules.index')] as $url) {
            $this->actingAs($officerUser)->get($url)
                ->assertOk()
                ->assertSee('data-dashboard-shortcuts', false)
                ->assertSee('+ Daftarkan Petani Mitra')
                ->assertSee('+ Daftarkan Plot Lahan')
                ->assertSee('Catat Realisasi Jadwal');
        }
        $this->actingAs($officerUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('+ Daftarkan Petani Mitra')
            ->assertSee('+ Daftarkan Plot Lahan')
            ->assertSee('Catat Realisasi Jadwal');

        // Admin Gudang: 4 shortcut persisten & seluruh target route merespons 200 OK dengan shortcut tetap tampil
        $this->actingAs($warehouseAdmin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('+ Setoran Panen')
            ->assertSee('Input Grading Mutu')
            ->assertSee('Verifikasi Petani &amp; Lahan', false)
            ->assertSee('Jadwal Tanam')
            ->assertDontSee('+ Daftarkan Petani Mitra')
            ->assertDontSee('+ Daftarkan Plot Lahan')
            ->assertDontSee('Master Gudang');

        foreach ([
            route('harvests.create'),
            route('inspections.create'),
            route('fields.index', ['status' => 'menunggu_verifikasi']),
            route('schedules.index'),
        ] as $url) {
            $this->actingAs($warehouseAdmin)->get($url)
                ->assertOk()
                ->assertSee('data-dashboard-shortcuts', false)
                ->assertSee('+ Setoran Panen')
                ->assertSee('Input Grading Mutu')
                ->assertSee('Verifikasi Petani &amp; Lahan', false)
                ->assertSee('Jadwal Tanam');
        }
        $this->actingAs($warehouseAdmin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('+ Setoran Panen')
            ->assertSee('Input Grading Mutu')
            ->assertSee('Verifikasi Petani &amp; Lahan', false);

        // Admin Operator: 4 shortcut master & seluruh target route merespons 200 OK dengan shortcut tetap tampil
        $this->actingAs($operator)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Master Gudang')
            ->assertSee('Master Kecamatan')
            ->assertSee('Musim Tanam')
            ->assertSee('Manajemen Akun Admin Gudang')
            ->assertDontSee('+ Daftarkan Petani Mitra')
            ->assertDontSee('+ Daftarkan Plot Lahan')
            ->assertDontSee('+ Setoran Panen')
            ->assertDontSee('Input Grading Mutu')
            ->assertDontSee('Verifikasi Petani &amp; Lahan', false);

        foreach ([
            route('warehouses.index'),
            route('districts.index'),
            route('seasons.index'),
            route('users.index'),
        ] as $url) {
            $this->actingAs($operator)->get($url)
                ->assertOk()
                ->assertSee('data-dashboard-shortcuts', false)
                ->assertSee('Master Gudang')
                ->assertSee('Master Kecamatan')
                ->assertSee('Musim Tanam')
                ->assertSee('Manajemen Akun Admin Gudang');
        }
        $this->actingAs($operator)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Master Gudang')
            ->assertSee('Master Kecamatan')
            ->assertSee('Musim Tanam')
            ->assertSee('Manajemen Akun Admin Gudang');

        // Petani Mitra: 3 shortcut portal petani & seluruh target route merespons 200 OK dengan shortcut tetap tampil
        $this->actingAs($farmerUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lahan Saya')
            ->assertSee('Jadwal Tanam')
            ->assertSee('Riwayat Panen &amp; Nota PDF', false)
            ->assertDontSee('+ Setoran Panen')
            ->assertDontSee('Master Gudang');

        foreach ([route('fields.index'), route('schedules.index'), route('harvests.index')] as $url) {
            $this->actingAs($farmerUser)->get($url)
                ->assertOk()
                ->assertSee('data-dashboard-shortcuts', false)
                ->assertSee('Lahan Saya')
                ->assertSee('Jadwal Tanam')
                ->assertSee('Riwayat Panen &amp; Nota PDF', false);
        }
        $this->actingAs($farmerUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lahan Saya')
            ->assertSee('Jadwal Tanam')
            ->assertSee('Riwayat Panen &amp; Nota PDF', false);
    }

    public function test_field_officer_submits_farmer_and_field_as_pending_and_warehouse_admin_verifies(): void
    {
        $district = District::create(['name' => 'Wuluhan']);
        $warehouse = Warehouse::create([
            'code' => 'GD-WUL-01',
            'name' => 'Gudang Wuluhan',
            'address' => 'Jl. Raya Wuluhan',
            'district_id' => $district->id,
        ]);
        $otherWarehouse = Warehouse::create([
            'code' => 'GD-KLS-01',
            'name' => 'Gudang Kalisat',
            'address' => 'Jl. Raya Kalisat',
            'district_id' => $district->id,
        ]);
        $season = Season::create([
            'name' => 'MT 2026 RBAC',
            'start_date' => '2026-04-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);
        $variety = Variety::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'BNO-R',
            'name' => 'Besuki Na-Oogst',
            'duration_days' => 90,
            'is_active' => true,
        ]);

        $officerUser = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petugas Wuluhan',
            'email' => 'officer-wul@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'aktif',
        ]);
        FieldOfficer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $officerUser->id,
            'district_id' => $district->id,
            'employee_no' => 'PL-WUL-01',
            'phone' => '081234567891',
        ]);

        $warehouseAdmin = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Admin Wuluhan',
            'email' => 'admin-wul@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);
        $otherAdmin = User::create([
            'warehouse_id' => $otherWarehouse->id,
            'name' => 'Admin Kalisat',
            'email' => 'admin-kls@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);

        // Petugas Lapangan mengajukan petani baru
        $this->actingAs($officerUser)->post(route('farmers.store'), [
            'district_id' => $district->id,
            'full_name' => 'Pak Karso',
            'nik' => '3509010101850001',
            'phone' => '081111222333',
            'address' => 'Dusun Krajan',
        ])->assertRedirect();

        $farmer = Farmer::withoutGlobalScopes()->where('full_name', 'Pak Karso')->firstOrFail();
        $this->assertNull($farmer->user_id);
        $this->assertSame('menunggu_verifikasi', $farmer->status);
        $this->assertSame($warehouse->id, $farmer->warehouse_id);
        $this->assertSame($district->id, $farmer->district_id);

        // Petugas Lapangan mengajukan lahan baru untuk petani tersebut
        $this->actingAs($officerUser)->post(route('fields.store'), [
            'farmer_id' => $farmer->id,
            'district_id' => $district->id,
            'season_id' => $season->id,
            'variety_id' => $variety->id,
            'name' => 'Lahan Krajan 1',
            'soil_type' => 'Alluvial',
            'area_ha' => 1.5,
            'latitude' => -8.3512,
            'longitude' => 113.5512,
            'planting_date' => '2026-05-01',
        ])->assertRedirect();

        $field = Field::withoutGlobalScopes()->where('name', 'Lahan Krajan 1')->firstOrFail();
        $this->assertSame('menunggu_verifikasi', $field->status);

        // Lahan berstatus menunggu_verifikasi tidak dapat dipilih untuk panen atau generate jadwal tanam
        $this->actingAs($warehouseAdmin)->get(route('harvests.create'))
            ->assertOk()
            ->assertDontSee('Lahan Krajan 1');

        $this->actingAs($warehouseAdmin)->post(route('harvests.store'), [
            'field_id' => $field->id,
            'season_id' => $season->id,
            'harvest_date' => '2026-07-01',
            'leaf_stage' => 'kaki',
            'weight_kg' => 120,
        ])->assertSessionHasErrors('field_id');
        $this->assertSame(0, Harvest::withoutGlobalScopes()->count());

        $this->actingAs($warehouseAdmin)->post(route('schedules.generate', $field), [
            'planting_date' => '2026-05-01',
        ])->assertSessionHasErrors();
        $this->assertSame(0, PlantingSchedule::withoutGlobalScopes()->count());

        // Petugas lapangan tidak dapat memverifikasi atau mencatat transaksi gudang
        $this->actingAs($officerUser)->patch(route('farmers.status', $farmer), ['status' => 'aktif'])->assertForbidden();
        $this->actingAs($officerUser)->patch(route('fields.verify', $field), ['status' => 'disetujui'])->assertForbidden();
        $this->actingAs($officerUser)->get(route('harvests.create'))->assertForbidden();
        $this->actingAs($officerUser)->get(route('inspections.create'))->assertForbidden();

        // Admin gudang lain tidak dapat memverifikasi pengajuan gudang ini
        $this->actingAs($otherAdmin)->patch(route('farmers.status', $farmer), ['status' => 'aktif'])->assertForbidden();
        $this->actingAs($otherAdmin)->patch(route('fields.verify', $field), ['status' => 'disetujui'])->assertNotFound();

        // Admin gudang tidak dapat membuka rute pendaftaran pengajuan baru
        $this->actingAs($warehouseAdmin)->get(route('farmers.create'))->assertForbidden();
        $this->actingAs($warehouseAdmin)->post(route('farmers.store'), ['full_name' => 'Ilegal'])->assertForbidden();
        $this->actingAs($warehouseAdmin)->get(route('fields.create'))->assertForbidden();
        $this->actingAs($warehouseAdmin)->post(route('fields.store'), ['name' => 'Ilegal'])->assertForbidden();

        // Admin gudang menyetujui petani & menolak lalu menyetujui lahan dengan catatan ke status_logs
        $this->actingAs($warehouseAdmin)->patch(route('farmers.status', $farmer), [
            'status' => 'aktif',
            'note' => 'Data petani tervalidasi',
        ])->assertRedirect(route('farmers.show', $farmer));
        $this->assertSame('aktif', $farmer->fresh()->status);

        $this->actingAs($warehouseAdmin)->patch(route('fields.verify', $field), [
            'status' => 'ditolak',
            'note' => 'Koordinat perlu diperjelas',
        ])->assertRedirect(route('fields.show', $field));
        $this->assertSame('ditolak', $field->fresh()->status);

        // Lahan ditolak tetap tidak bisa dibuat setoran panen
        $this->actingAs($warehouseAdmin)->post(route('harvests.store'), [
            'field_id' => $field->id,
            'season_id' => $season->id,
            'harvest_date' => '2026-07-01',
            'leaf_stage' => 'kaki',
            'weight_kg' => 120,
        ])->assertSessionHasErrors('field_id');

        $this->actingAs($warehouseAdmin)->patch(route('fields.verify', $field), [
            'status' => 'disetujui',
            'note' => 'Batas lahan sesuai',
        ])->assertRedirect(route('fields.show', $field));
        $this->assertSame('disetujui', $field->fresh()->status);

        $this->assertDatabaseHas('status_logs', [
            'loggable_type' => Farmer::class,
            'loggable_id' => $farmer->id,
            'status' => 'aktif',
            'note' => 'Data petani tervalidasi',
            'user_id' => $warehouseAdmin->id,
        ]);
        $this->assertDatabaseHas('status_logs', [
            'loggable_type' => Field::class,
            'loggable_id' => $field->id,
            'status' => 'ditolak',
            'note' => 'Koordinat perlu diperjelas',
            'user_id' => $warehouseAdmin->id,
        ]);
        $this->assertDatabaseHas('status_logs', [
            'loggable_type' => Field::class,
            'loggable_id' => $field->id,
            'status' => 'disetujui',
            'note' => 'Batas lahan sesuai',
            'user_id' => $warehouseAdmin->id,
        ]);

        // Setelah disetujui, lahan dapat dipilih di form panen
        $this->actingAs($warehouseAdmin)->get(route('harvests.create'))
            ->assertOk()
            ->assertSee('Lahan Krajan 1');
    }

    public function test_admin_operator_receives_403_on_submission_and_daily_transaction_routes(): void
    {
        $district = District::create(['name' => 'Mayang']);
        $warehouse = Warehouse::create([
            'code' => 'GD-MYG-01',
            'name' => 'Gudang Mayang',
            'address' => 'Jl. Raya Mayang',
            'district_id' => $district->id,
        ]);

        $operator = User::create([
            'name' => 'Operator Global',
            'email' => 'op-global@test.id',
            'role' => 'admin_operator',
            'status' => 'aktif',
        ]);

        $farmer = Farmer::create([
            'warehouse_id' => $warehouse->id,
            'district_id' => $district->id,
            'code' => 'PTN-OP-001',
            'full_name' => 'Pak Darso',
            'status' => 'menunggu_verifikasi',
        ]);

        $field = Field::create([
            'warehouse_id' => $warehouse->id,
            'farmer_id' => $farmer->id,
            'district_id' => $district->id,
            'name' => 'Lahan Mayang',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->actingAs($operator)->get(route('warehouses.index'))->assertOk();
        $this->actingAs($operator)->get(route('seasons.index'))->assertOk();
        $this->actingAs($operator)->get(route('districts.index'))->assertOk();
        $this->actingAs($operator)->get(route('users.index'))->assertOk();

        $this->actingAs($operator)->get(route('farmers.create'))->assertForbidden();
        $this->actingAs($operator)->post(route('farmers.store'), ['full_name' => 'Test'])->assertForbidden();
        $this->actingAs($operator)->patch(route('farmers.status', $farmer), ['status' => 'aktif'])->assertForbidden();
        $this->actingAs($operator)->get(route('fields.create'))->assertForbidden();
        $this->actingAs($operator)->post(route('fields.store'), ['name' => 'Test'])->assertForbidden();
        $this->actingAs($operator)->patch(route('fields.verify', $field), ['status' => 'disetujui'])->assertForbidden();
        $this->actingAs($operator)->post(route('schedules.generate', $field), ['planting_date' => '2026-05-01'])->assertForbidden();
        $this->actingAs($operator)->get(route('harvests.create'))->assertForbidden();
        $this->actingAs($operator)->post(route('harvests.store'), [])->assertForbidden();
        $this->actingAs($operator)->get(route('inspections.create'))->assertForbidden();
        $this->actingAs($operator)->post(route('inspections.store'), [])->assertForbidden();
        $this->actingAs($operator)->get(route('varieties.create'))->assertForbidden();
        $this->actingAs($operator)->post(route('varieties.store'), [])->assertForbidden();
        $this->actingAs($operator)->post(route('grade-standards.store'), [])->assertForbidden();
    }

    public function test_field_detail_and_farmer_index_action_controls_follow_status_and_role(): void
    {
        $district = District::create(['name' => 'Ambulu']);
        $warehouse = Warehouse::create([
            'code' => 'GD-ACT-01',
            'name' => 'Gudang Ambulu',
            'address' => 'Jl. Ambulu',
            'district_id' => $district->id,
        ]);
        $season = Season::create([
            'name' => 'MT 2026 Aksi',
            'start_date' => '2026-04-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);
        $variety = Variety::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'BNO-ACT',
            'name' => 'Besuki Aksi',
            'duration_days' => 90,
            'is_active' => true,
        ]);

        $warehouseAdmin = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Admin Verifikator',
            'email' => 'ag-act@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);
        $officerUser = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petugas Aksi',
            'email' => 'pl-act@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'aktif',
        ]);
        FieldOfficer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $officerUser->id,
            'district_id' => $district->id,
            'employee_no' => 'PL-ACT-01',
        ]);

        $farmerUser = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petani Aksi',
            'email' => 'ptn-act@test.id',
            'role' => 'petani',
            'status' => 'aktif',
        ]);
        $farmer = Farmer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $farmerUser->id,
            'district_id' => $district->id,
            'code' => 'PTN-ACT-01',
            'full_name' => 'Pak Pending Aksi',
            'status' => 'menunggu_verifikasi',
        ]);

        $field = Field::create([
            'warehouse_id' => $warehouse->id,
            'farmer_id' => $farmer->id,
            'district_id' => $district->id,
            'season_id' => $season->id,
            'variety_id' => $variety->id,
            'name' => 'Lahan Aksi Kontrol',
            'status' => 'menunggu_verifikasi',
        ]);

        // Daftar Petani: kolom AKSI & tombol Setujui/Tolak tampil untuk admin_gudang saat menunggu_verifikasi, tersembunyi untuk petugas_lapangan
        $this->actingAs($warehouseAdmin)->get(route('farmers.index'))
            ->assertOk()
            ->assertSee('AKSI')
            ->assertSee('Setujui')
            ->assertSee('Tolak');

        $this->actingAs($officerUser)->get(route('farmers.index'))
            ->assertOk()
            ->assertDontSee('>AKSI<', false)
            ->assertDontSee('>Setujui<', false);

        // Admin Gudang menyetujui petani langsung dari daftar petani (redirect_to=index)
        $this->actingAs($warehouseAdmin)->patch(route('farmers.status', $farmer), [
            'status' => 'aktif',
            'redirect_to' => 'index',
        ])->assertRedirect(route('farmers.index'));
        $this->assertSame('aktif', $farmer->fresh()->status);

        // Detail Lahan saat menunggu_verifikasi:
        // - admin_gudang melihat form Verifikasi Admin Gudang & Hapus Lahan, TIDAK melihat Edit Lahan
        // - petugas_lapangan melihat Edit Lahan, TIDAK melihat form Verifikasi Admin Gudang
        $this->actingAs($warehouseAdmin)->get(route('fields.show', $field))
            ->assertOk()
            ->assertSee('Verifikasi Admin Gudang')
            ->assertSee('Setujui / Konfirmasi')
            ->assertSee('Hapus Lahan')
            ->assertDontSee('Edit Lahan');

        $this->actingAs($warehouseAdmin)->get(route('fields.edit', $field))->assertForbidden();

        $this->actingAs($officerUser)->get(route('fields.show', $field))
            ->assertOk()
            ->assertSee('Edit Lahan')
            ->assertDontSee('Verifikasi Admin Gudang')
            ->assertDontSee('Setujui / Konfirmasi');
        $this->actingAs($officerUser)->get(route('fields.edit', $field))->assertOk();

        // Admin Gudang menyetujui lahan -> form verifikasi berubah menjadi kotak info Status Verifikasi (verifiedBy & verified_at)
        // dan Edit Lahan terkunci untuk petugas_lapangan
        $this->actingAs($warehouseAdmin)->patch(route('fields.verify', $field), [
            'status' => 'disetujui',
            'planting_date' => '2026-05-10',
            'note' => 'Terverifikasi oke',
        ])->assertRedirect(route('fields.show', $field));

        $this->actingAs($warehouseAdmin)->get(route('fields.show', $field))
            ->assertOk()
            ->assertSee('Status Verifikasi')
            ->assertSee('Admin Verifikator')
            ->assertDontSee('Verifikasi Admin Gudang')
            ->assertDontSee('Setujui / Konfirmasi')
            ->assertDontSee('>Selesai<', false);

        $this->actingAs($farmerUser)->get(route('fields.show', $field))
            ->assertOk()
            ->assertSee('Status Verifikasi')
            ->assertSee('Admin Verifikator')
            ->assertDontSee('>Selesai<', false)
            ->assertDontSee('Edit Lahan');

        // Petugas Lapangan tidak bisa edit lahan yang sudah disetujui, namun bisa klik Selesai pada jadwal budidaya
        $this->actingAs($officerUser)->get(route('fields.show', $field))
            ->assertOk()
            ->assertDontSee('Edit Lahan')
            ->assertSee('>Selesai<', false);
        $this->actingAs($officerUser)->get(route('fields.edit', $field))->assertForbidden();

        $schedule = PlantingSchedule::where('field_id', $field->id)->orderBy('sequence_order')->firstOrFail();
        $this->actingAs($warehouseAdmin)->patch(route('schedules.update', $schedule), [
            'actual_date' => '2026-05-01',
        ])->assertForbidden();

        $this->actingAs($officerUser)->patch(route('schedules.update', $schedule), [
            'actual_date' => '2026-05-01',
        ])->assertRedirect();
        $this->assertSame('selesai', $schedule->fresh()->status);

        // Setelah memiliki catatan panen, Hapus Lahan diblokir
        Harvest::create([
            'warehouse_id' => $warehouse->id,
            'field_id' => $field->id,
            'season_id' => $season->id,
            'harvest_date' => '2026-07-15',
            'leaf_stage' => 'kaki',
            'weight_kg' => 100,
            'recorded_by' => $warehouseAdmin->id,
        ]);

        $this->actingAs($warehouseAdmin)->get(route('fields.show', $field))
            ->assertOk()
            ->assertDontSee('Hapus Lahan')
            ->assertSee('Terkunci (memiliki catatan panen)');
        $this->actingAs($warehouseAdmin)->delete(route('fields.destroy', $field))->assertForbidden();
        $this->assertNotSoftDeleted('fields', ['id' => $field->id]);
    }
}
