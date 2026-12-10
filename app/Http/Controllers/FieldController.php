<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Farmer;
use App\Models\Field;
use App\Models\Season;
use App\Models\StatusLog;
use App\Models\Variety;
use App\Services\PlantingScheduleGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class FieldController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Field::class);

        $user = $request->user();

        $fields = Field::with(['farmer', 'district', 'variety', 'season', 'warehouse'])
            ->forUser($user)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('district_id'), fn ($q) => $q->where('district_id', $request->integer('district_id')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $districts = District::orderBy('name')->get();

        return view('fields.index', compact('fields', 'districts'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Field::class);

        return view('fields.form', $this->formData($request, new Field));
    }

    public function store(Request $request, PlantingScheduleGenerator $generator): RedirectResponse
    {
        $this->authorize('create', Field::class);

        $user = $request->user();
        $validated = $this->validateField($request);

        $farmer = Farmer::forUser($user)->findOrFail($validated['farmer_id']);

        if ($user->isRole('petugas_lapangan') && $user->fieldOfficer?->district_id) {
            $validated['district_id'] = $user->fieldOfficer->district_id;
        }

        $boundary = ! empty($validated['boundary'])
            ? json_decode($validated['boundary'], true)
            : null;

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('fields', 'public')
            : null;

        try {
            $field = DB::transaction(function () use ($user, $farmer, $validated, $boundary, $photoPath, $generator): Field {
                $status = $user->isRole('petugas_lapangan') ? 'menunggu_verifikasi' : 'disetujui';

                $field = Field::create([
                    'warehouse_id' => $farmer->warehouse_id,
                    'farmer_id' => $farmer->id,
                    'district_id' => $validated['district_id'],
                    'season_id' => $validated['season_id'] ?? null,
                    'variety_id' => $validated['variety_id'] ?? null,
                    'name' => $validated['name'],
                    'soil_type' => $validated['soil_type'] ?? null,
                    'area_ha' => $validated['area_ha'] ?? null,
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                    'boundary' => $boundary,
                    'planting_date' => $validated['planting_date'] ?? null,
                    'photo_path' => $photoPath,
                    'status' => $status,
                    'verified_by' => $status === 'disetujui' ? $user->id : null,
                    'verified_at' => $status === 'disetujui' ? now() : null,
                ]);

                StatusLog::log($field, $status, 'Data lahan didaftarkan oleh '.$user->name, $user->id);

                if ($status === 'disetujui' && $field->planting_date) {
                    $generator->generateForField($field->load('variety'));
                }

                return $field;
            });
        } catch (Throwable $e) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $e;
        }

        return redirect()->route('fields.show', $field)->with('status', 'Data lahan tembakau berhasil disimpan.');
    }

    public function show(Field $field): View
    {
        $this->authorize('view', $field);

        $field->load([
            'farmer',
            'district',
            'season',
            'variety',
            'verifier',
            'verifiedBy',
            'plantingSchedules',
            'harvests.inspections',
            'statusLogs.user',
        ]);

        return view('fields.show', compact('field'));
    }

    public function edit(Request $request, Field $field): View
    {
        $this->authorize('update', $field);

        return view('fields.form', $this->formData($request, $field));
    }

    public function update(Request $request, Field $field, PlantingScheduleGenerator $generator): RedirectResponse
    {
        $this->authorize('update', $field);

        $user = $request->user();
        $validated = $this->validateField($request, $field->warehouse_id);
        $farmer = Farmer::forUser($user)->findOrFail($validated['farmer_id']);

        if ($user->isRole('petugas_lapangan') && $user->fieldOfficer?->district_id) {
            $validated['district_id'] = $user->fieldOfficer->district_id;
        }

        $boundary = ! empty($validated['boundary'])
            ? json_decode($validated['boundary'], true)
            : null;

        $oldPhotoPath = $field->photo_path;
        $newPhotoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('fields', 'public')
            : null;
        $photoPath = $newPhotoPath ?? $oldPhotoPath;

        $previousPlantingDate = $field->planting_date?->toDateString();
        $previousVarietyId = $field->variety_id;
        $newPlantingDate = $validated['planting_date'] ?? null;
        $newVarietyId = isset($validated['variety_id']) ? (int) $validated['variety_id'] : null;

        try {
            DB::transaction(function () use (
                $field,
                $farmer,
                $validated,
                $boundary,
                $photoPath,
                $generator,
                $previousPlantingDate,
                $previousVarietyId,
                $newPlantingDate,
                $newVarietyId
            ): void {
                $field->update([
                    'farmer_id' => $farmer->id,
                    'district_id' => $validated['district_id'],
                    'season_id' => $validated['season_id'] ?? null,
                    'variety_id' => $validated['variety_id'] ?? null,
                    'name' => $validated['name'],
                    'soil_type' => $validated['soil_type'] ?? null,
                    'area_ha' => $validated['area_ha'] ?? null,
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                    'boundary' => $boundary,
                    'planting_date' => $newPlantingDate,
                    'photo_path' => $photoPath,
                ]);

                $scheduleChanged = $previousPlantingDate !== $newPlantingDate
                    || $previousVarietyId !== $newVarietyId
                    || ! $field->plantingSchedules()->exists();

                if ($field->status === 'disetujui' && $field->planting_date && $scheduleChanged) {
                    $generator->generateForField($field->load('variety'), forceRegenerate: true);
                }
            });
        } catch (Throwable $e) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $e;
        }

        if ($newPhotoPath && $oldPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()->route('fields.show', $field)->with('status', 'Data lahan berhasil diperbarui.');
    }

    public function verify(Request $request, Field $field, PlantingScheduleGenerator $generator): RedirectResponse
    {
        $this->authorize('verify', $field);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'planting_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['status'] === 'ditolak' && empty(trim((string) ($validated['note'] ?? '')))) {
            return back()->withErrors(['note' => 'Alasan penolakan wajib diisi.']);
        }

        DB::transaction(function () use ($request, $field, $validated, $generator): void {
            $field->update([
                'status' => $validated['status'],
                'planting_date' => $validated['planting_date'] ?? $field->planting_date,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            StatusLog::log($field, $validated['status'], $validated['note'] ?? null, $request->user()->id);

            if ($validated['status'] === 'disetujui' && $field->planting_date) {
                $generator->generateForField($field->load('variety'), forceRegenerate: true);
            }
        });

        return redirect()->route('fields.show', $field)->with('status', 'Status verifikasi lahan berhasil diperbarui.');
    }

    public function destroy(Field $field): RedirectResponse
    {
        $this->authorize('delete', $field);

        if ($field->harvests()->exists()) {
            return back()->withErrors([
                'field' => 'Lahan yang sudah memiliki catatan panen tidak dapat dihapus.',
            ]);
        }

        $field->delete();

        return redirect()->route('fields.index')->with('status', 'Data lahan berhasil diarsipkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateField(Request $request, ?int $warehouseId = null): array
    {
        $targetWarehouseId = $warehouseId ?? $request->user()?->warehouse_id;

        $varietyRule = $targetWarehouseId
            ? Rule::exists('varieties', 'id')->where('warehouse_id', $targetWarehouseId)->whereNull('deleted_at')
            : Rule::exists('varieties', 'id')->whereNull('deleted_at');

        return $request->validate([
            'farmer_id' => ['required', Rule::exists('farmers', 'id')->whereNull('deleted_at')],
            'district_id' => ['required', Rule::exists('districts', 'id')->whereNull('deleted_at')],
            'season_id' => ['nullable', Rule::exists('seasons', 'id')->whereNull('deleted_at')],
            'variety_id' => ['nullable', $varietyRule],
            'name' => ['required', 'string', 'max:255'],
            'soil_type' => ['nullable', 'string', 'max:50'],
            'area_ha' => ['nullable', 'numeric', 'min:0.01', 'max:10000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'boundary' => [
                'nullable',
                'json',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $decoded = json_decode((string) $value, true);
                    $ring = $decoded['coordinates'][0] ?? null;

                    if (! is_array($decoded) || ($decoded['type'] ?? null) !== 'Polygon' || ! is_array($ring) || count($ring) < 4) {
                        $fail('Batas poligon lahan harus berupa GeoJSON Polygon yang valid.');
                    }
                },
            ],
            'planting_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, Field $field): array
    {
        $user = $request->user();

        return [
            'field' => $field,
            'farmers' => Farmer::forUser($user)->orderBy('full_name')->get(),
            'districts' => $user->isRole('petugas_lapangan') && $user->fieldOfficer?->district_id
                ? District::where('id', $user->fieldOfficer->district_id)->get()
                : District::orderBy('name')->get(),
            'seasons' => Season::orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'varieties' => Variety::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
