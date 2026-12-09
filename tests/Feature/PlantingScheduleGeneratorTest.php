<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Farmer;
use App\Models\Field;
use App\Models\FieldOfficer;
use App\Models\PlantingSchedule;
use App\Models\Season;
use App\Models\User;
use App\Models\Variety;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantingScheduleGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_approving_field_generates_planting_schedules_and_officer_can_record_actual_date(): void
    {
        $district = District::create(['name' => 'Kalisat']);
        $warehouse = Warehouse::create(['code' => 'GDG-KLS', 'name' => 'Gudang Kalisat', 'district_id' => $district->id]);
        $season = Season::create(['name' => 'MT 2026', 'start_date' => '2026-05-01', 'end_date' => '2026-11-30', 'is_active' => true]);
        $variety = Variety::create(['warehouse_id' => $warehouse->id, 'code' => 'BNO', 'name' => 'Besuki Na-Oogst', 'duration_days' => 90, 'is_active' => true]);

        $admin = User::create(['warehouse_id' => $warehouse->id, 'name' => 'Admin Gudang', 'email' => 'ag@test.id', 'role' => 'admin_gudang', 'status' => 'aktif']);
        $officerUser = User::create(['warehouse_id' => $warehouse->id, 'name' => 'Petugas Kalisat', 'email' => 'pk@test.id', 'role' => 'petugas_lapangan', 'status' => 'aktif']);
        FieldOfficer::create(['warehouse_id' => $warehouse->id, 'user_id' => $officerUser->id, 'district_id' => $district->id, 'employee_no' => 'PL-KLS-1']);

        $farmer = Farmer::create([
            'warehouse_id' => $warehouse->id,
            'district_id' => $district->id,
            'code' => 'PTN-KLS-1',
            'full_name' => 'Pak Tani',
            'status' => 'aktif',
        ]);

        $field = Field::create([
            'warehouse_id' => $warehouse->id,
            'farmer_id' => $farmer->id,
            'district_id' => $district->id,
            'season_id' => $season->id,
            'variety_id' => $variety->id,
            'name' => 'Blok Kalisat Utara',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->actingAs($admin)
            ->patch(route('fields.verify', $field), [
                'status' => 'disetujui',
                'planting_date' => '2026-06-01',
                'note' => 'Lahan sesuai syarat',
            ])
            ->assertRedirect(route('fields.show', $field));

        $field->refresh();
        $this->assertSame('disetujui', $field->status);

        $schedules = PlantingSchedule::where('field_id', $field->id)->orderBy('sequence_order')->get();
        $this->assertCount(7, $schedules);
        $this->assertSame('2026-06-01', $schedules->firstWhere('sequence_order', 3)->planned_date->toDateString());
        $this->assertSame('2026-08-30', $schedules->firstWhere('sequence_order', 7)->planned_date->toDateString());

        $this->assertDatabaseHas('status_logs', [
            'loggable_id' => $field->id,
            'status' => 'disetujui',
        ]);

        $firstStage = $schedules->first();
        $this->actingAs($officerUser)
            ->patch(route('schedules.update', $firstStage), [
                'actual_date' => '2026-05-01',
                'notes' => 'Bibit sudah disemai',
            ])
            ->assertRedirect();

        $firstStage->refresh();
        $this->assertSame('selesai', $firstStage->status);
        $this->assertSame('2026-05-01', $firstStage->actual_date->toDateString());

        // Regenerating schedules updates planned dates while preserving completed actual_date & notes
        $this->actingAs($admin)
            ->post(route('schedules.generate', $field), [
                'planting_date' => '2026-06-10',
            ])
            ->assertRedirect(route('fields.show', $field));

        $regenerated = PlantingSchedule::where('field_id', $field->id)->orderBy('sequence_order')->get();
        $this->assertCount(7, $regenerated);
        $this->assertSame('2026-06-10', $regenerated->firstWhere('sequence_order', 3)->planned_date->toDateString());
        $preservedFirst = $regenerated->firstWhere('sequence_order', 1);
        $this->assertSame('selesai', $preservedFirst->status);
        $this->assertSame('2026-05-01', $preservedFirst->actual_date->toDateString());
        $this->assertSame('Bibit sudah disemai', $preservedFirst->notes);
    }

    public function test_schedule_cannot_be_generated_for_unapproved_field(): void
    {
        $district = District::create(['name' => 'Kalisat']);
        $warehouse = Warehouse::create(['code' => 'GDG-K2', 'name' => 'Gudang K2', 'district_id' => $district->id]);
        $admin = User::create(['warehouse_id' => $warehouse->id, 'name' => 'Admin K2', 'email' => 'agk2@test.id', 'role' => 'admin_gudang', 'status' => 'aktif']);
        $farmer = Farmer::create(['warehouse_id' => $warehouse->id, 'district_id' => $district->id, 'code' => 'PTN-K2-1', 'full_name' => 'Petani K2', 'status' => 'aktif']);
        $rejectedField = Field::create(['warehouse_id' => $warehouse->id, 'farmer_id' => $farmer->id, 'district_id' => $district->id, 'name' => 'Lahan Ditolak', 'status' => 'ditolak']);

        $this->actingAs($admin)
            ->post(route('schedules.generate', $rejectedField), [
                'planting_date' => '2026-06-15',
            ])
            ->assertSessionHasErrors('field');

        $rejectedField->refresh();
        $this->assertNull($rejectedField->planting_date);
        $this->assertDatabaseCount('planting_schedules', 0);
    }
}
