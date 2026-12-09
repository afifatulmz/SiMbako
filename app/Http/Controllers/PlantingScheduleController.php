<?php

namespace App\Http\Controllers;

use App\Models\Field;
use App\Models\PlantingSchedule;
use App\Models\Season;
use App\Services\PlantingScheduleGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlantingScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PlantingSchedule::class);

        $user = $request->user();

        $schedules = PlantingSchedule::with(['field.farmer', 'field.variety', 'field.season', 'field.district'])
            ->forUser($user)
            ->when($request->filled('field_id'), fn ($q) => $q->where('field_id', $request->integer('field_id')))
            ->when($request->filled('season_id'), fn ($q) => $q->whereHas('field', fn ($fq) => $fq->where('season_id', $request->integer('season_id'))))
            ->orderBy('planned_date')
            ->orderBy('sequence_order')
            ->paginate(20)
            ->withQueryString();

        $fields = Field::with('farmer')
            ->forUser($user)
            ->where('status', 'disetujui')
            ->orderBy('name')
            ->get();

        $seasons = Season::orderByDesc('is_active')->orderByDesc('start_date')->get();

        return view('schedules.index', compact('schedules', 'fields', 'seasons'));
    }

    public function generate(Request $request, Field $field, PlantingScheduleGenerator $generator): RedirectResponse
    {
        $this->authorize('verify', $field);

        if ($field->status !== 'disetujui') {
            return back()->withErrors([
                'field' => 'Jadwal tanam hanya dapat dibuat untuk lahan yang sudah disetujui.',
            ]);
        }

        $validated = $request->validate([
            'planting_date' => ['required', 'date'],
        ]);

        $field->update(['planting_date' => $validated['planting_date']]);
        $generator->generateForField($field->load('variety'), forceRegenerate: true);

        return redirect()->route('fields.show', $field)->with('status', 'Jadwal tanam otomatis berhasil dibuat.');
    }

    public function update(Request $request, PlantingSchedule $plantingSchedule): RedirectResponse
    {
        $this->authorize('update', $plantingSchedule);

        $validated = $request->validate([
            'actual_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $plantingSchedule->update([
            'actual_date' => $validated['actual_date'],
            'status' => 'selesai',
            'notes' => $validated['notes'] ?? $plantingSchedule->notes,
        ]);

        return back()->with('status', 'Realisasi tahapan budidaya berhasil dicatat.');
    }
}
