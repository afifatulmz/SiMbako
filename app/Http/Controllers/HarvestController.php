<?php

namespace App\Http\Controllers;

use App\Models\Field;
use App\Models\GradeStandard;
use App\Models\Harvest;
use App\Models\Season;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HarvestController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Harvest::class);

        $user = $request->user();

        $harvests = Harvest::with(['field.farmer', 'field.variety', 'season', 'inspections'])
            ->forUser($user)
            ->when($request->filled('season_id'), fn ($q) => $q->where('season_id', $request->integer('season_id')))
            ->when($request->filled('leaf_stage'), fn ($q) => $q->where('leaf_stage', $request->string('leaf_stage')->toString()))
            ->latest('harvest_date')
            ->paginate(15)
            ->withQueryString();

        $seasons = Season::orderByDesc('is_active')->orderByDesc('start_date')->get();

        return view('harvests.index', compact('harvests', 'seasons'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Harvest::class);

        $fields = Field::with(['farmer', 'variety'])
            ->where('status', 'disetujui')
            ->orderBy('name')
            ->get();

        $seasons = Season::orderByDesc('is_active')->orderByDesc('start_date')->get();

        return view('harvests.form', [
            'harvest' => new Harvest(['harvest_date' => now()->toDateString()]),
            'fields' => $fields,
            'seasons' => $seasons,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Harvest::class);

        $validated = $request->validate([
            'field_id' => ['required', 'exists:fields,id'],
            'season_id' => ['nullable', 'exists:seasons,id'],
            'harvest_date' => ['required', 'date'],
            'leaf_stage' => ['required', Rule::in(['kaki', 'tengah', 'pucuk'])],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:100000'],
            'notes' => ['nullable', 'string'],
        ]);

        $field = Field::findOrFail($validated['field_id']);

        if ($field->status !== 'disetujui') {
            return back()
                ->withInput()
                ->withErrors(['field_id' => 'Setoran panen hanya dapat dicatat untuk lahan yang berstatus disetujui.']);
        }

        $harvest = DB::transaction(fn () => Harvest::create([
            'warehouse_id' => $field->warehouse_id,
            'field_id' => $field->id,
            'season_id' => $validated['season_id'] ?? $field->season_id,
            'harvest_date' => $validated['harvest_date'],
            'leaf_stage' => $validated['leaf_stage'],
            'weight_kg' => $validated['weight_kg'],
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $request->user()->id,
        ]));

        return redirect()->route('harvests.show', $harvest)->with('status', 'Setoran panen '.$harvest->note_number.' berhasil dicatat.');
    }

    public function show(Harvest $harvest): View
    {
        $this->authorize('view', $harvest);

        $harvest->load(['field.farmer', 'field.district', 'field.variety', 'season', 'recorder', 'inspections.inspector']);

        $gradeStandards = GradeStandard::withoutGlobalScopes()
            ->where('warehouse_id', $harvest->warehouse_id)
            ->where('is_active', true)
            ->orderBy('leaf_position')
            ->orderBy('grade')
            ->get();

        return view('harvests.show', compact('harvest', 'gradeStandards'));
    }

    public function destroy(Harvest $harvest): RedirectResponse
    {
        $this->authorize('delete', $harvest);

        $photoPaths = $harvest->inspections()
            ->whereNotNull('photo_path')
            ->pluck('photo_path')
            ->all();

        $harvest->delete();

        foreach ($photoPaths as $path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('harvests.index')->with('status', 'Data setoran panen berhasil dihapus.');
    }
}
