<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Farmer;
use App\Models\FieldOfficer;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarAndOperatorDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_operator_sidebar_master_tabs_and_dashboard_kpis(): void
    {
        $district = District::create(['name' => 'Ambulu']);
        Warehouse::create([
            'code' => 'GD-OP-01',
            'name' => 'Gudang Ambulu',
            'address' => 'Jl. Ambulu',
            'district_id' => $district->id,
        ]);
        Warehouse::create([
            'code' => 'GD-OP-02',
            'name' => 'Gudang Wuluhan',
            'address' => 'Jl. Wuluhan',
            'district_id' => $district->id,
        ]);

        $operator = User::create([
            'name' => 'Admin Operator',
            'email' => 'op-nav@test.id',
            'role' => 'admin_operator',
            'status' => 'aktif',
        ]);

        // Dashboard KPI & Rekapitulasi Lintas Gudang
        $this->actingAs($operator)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Master Kecamatan')
            ->assertSee('Master Gudang')
            ->assertSee('Musim Tanam')
            ->assertSee('Manajemen Akun')
            ->assertSee('Laporan')
            ->assertSee('Gudang Mitra Aktif')
            ->assertSee('Pantauan lintas gudang')
            ->assertSee('Rekapitulasi Lintas Gudang')
            ->assertSee('Manajemen Akun Admin Gudang')
            ->assertDontSee('Perlu Verifikasi')
            ->assertDontSee('Menunggu cek')
            ->assertDontSee('Butuh realisasi');

        // Navigasi sidebar & sub-tab horizontal konsisten di seluruh halaman master & laporan Admin Operator
        $masterPages = [
            route('districts.index'),
            route('warehouses.index'),
            route('seasons.index'),
            route('users.index'),
            route('reports.index'),
        ];

        foreach ($masterPages as $url) {
            $response = $this->actingAs($operator)->get($url)->assertOk();

            $response
                ->assertSee('Master Kecamatan')
                ->assertSee('Master Gudang')
                ->assertSee('Musim Tanam')
                ->assertSee('Manajemen Akun')
                ->assertSee('Laporan')
                ->assertDontSee('href="'.route('farmers.index').'"', false)
                ->assertDontSee('href="'.route('fields.index').'"', false)
                ->assertDontSee('href="'.route('schedules.index').'"', false)
                ->assertDontSee('href="'.route('harvests.index').'"', false)
                ->assertDontSee('href="'.route('inspections.index').'"', false)
                ->assertDontSee('href="'.route('varieties.index').'"', false)
                ->assertDontSee('href="'.route('grade-standards.index').'"', false);
        }

        // Tab navigasi cepat khusus Admin Operator tampil di 4 halaman master
        foreach ([route('districts.index'), route('warehouses.index'), route('seasons.index'), route('users.index')] as $masterUrl) {
            $this->actingAs($operator)->get($masterUrl)
                ->assertOk()
                ->assertSee('Navigasi Cepat Master Global');
        }
    }

    public function test_role_specific_sidebar_menus_and_route_protections(): void
    {
        $district = District::create(['name' => 'Kalisat']);
        $warehouse = Warehouse::create([
            'code' => 'GD-KLS-NAV',
            'name' => 'Gudang Kalisat',
            'address' => 'Jl. Kalisat',
            'district_id' => $district->id,
        ]);

        $warehouseAdmin = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Admin Gudang Nav',
            'email' => 'ag-nav@test.id',
            'role' => 'admin_gudang',
            'status' => 'aktif',
        ]);

        $officer = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petugas Nav',
            'email' => 'pl-nav@test.id',
            'role' => 'petugas_lapangan',
            'status' => 'aktif',
        ]);
        FieldOfficer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $officer->id,
            'district_id' => $district->id,
            'employee_no' => 'PL-NAV-01',
        ]);

        $farmerUser = User::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Petani Nav',
            'email' => 'ptn-nav@test.id',
            'role' => 'petani',
            'status' => 'aktif',
        ]);
        Farmer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $farmerUser->id,
            'district_id' => $district->id,
            'code' => 'PTN-NAV-01',
            'full_name' => 'Petani Nav',
            'status' => 'aktif',
        ]);

        // Admin Gudang melihat menu operasional gudangnya tanpa tab Master Admin Operator
        $this->actingAs($warehouseAdmin)->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('Navigasi Cepat Master Global')
            ->assertSee('href="'.route('farmers.index').'"', false)
            ->assertSee('href="'.route('fields.index').'"', false)
            ->assertSee('href="'.route('schedules.index').'"', false)
            ->assertSee('href="'.route('harvests.index').'"', false)
            ->assertSee('href="'.route('inspections.index').'"', false)
            ->assertSee('href="'.route('varieties.index').'"', false)
            ->assertSee('href="'.route('grade-standards.index').'"', false)
            ->assertSee('href="'.route('reports.index').'"', false)
            ->assertSee('href="'.route('users.index').'"', false)
            ->assertDontSee('href="'.route('districts.index').'"', false)
            ->assertDontSee('href="'.route('warehouses.index').'"', false)
            ->assertDontSee('href="'.route('seasons.index').'"', false);

        // Petugas Lapangan hanya melihat Dashboard, Petani Mitra, Lahan Tembakau, Jadwal Tanam di sidebar
        $this->actingAs($officer)->get(route('farmers.index'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('href="'.route('farmers.index').'"', false)
            ->assertSee('href="'.route('fields.index').'"', false)
            ->assertSee('href="'.route('schedules.index').'"', false)
            ->assertDontSee('href="'.route('harvests.index').'"', false)
            ->assertDontSee('href="'.route('inspections.index').'"', false)
            ->assertDontSee('href="'.route('varieties.index').'"', false)
            ->assertDontSee('href="'.route('grade-standards.index').'"', false)
            ->assertDontSee('href="'.route('reports.index').'"', false)
            ->assertDontSee('href="'.route('users.index').'"', false);

        // Petani hanya melihat Dashboard, Lahan Saya, Jadwal Tanam, Riwayat Panen di sidebar
        $this->actingAs($farmerUser)->get(route('fields.index'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('Lahan Saya')
            ->assertSee('Jadwal Tanam')
            ->assertSee('Riwayat Panen')
            ->assertDontSee('href="'.route('farmers.index').'"', false)
            ->assertDontSee('href="'.route('inspections.index').'"', false)
            ->assertDontSee('href="'.route('varieties.index').'"', false)
            ->assertDontSee('href="'.route('grade-standards.index').'"', false)
            ->assertDontSee('href="'.route('reports.index').'"', false)
            ->assertDontSee('href="'.route('users.index').'"', false);

        // Proteksi middleware rute master & manajemen akun tetap aktif
        foreach ([$warehouseAdmin, $officer, $farmerUser] as $nonOperator) {
            $this->actingAs($nonOperator)->get(route('districts.index'))->assertForbidden();
            $this->actingAs($nonOperator)->get(route('warehouses.index'))->assertForbidden();
            $this->actingAs($nonOperator)->get(route('seasons.index'))->assertForbidden();
        }

        foreach ([$officer, $farmerUser] as $nonUserManager) {
            $this->actingAs($nonUserManager)->get(route('users.index'))->assertForbidden();
        }
    }
}
