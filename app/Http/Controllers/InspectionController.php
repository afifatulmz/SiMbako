<?php

namespace App\Http\Controllers;

use App\Models\GradeStandard;
use App\Models\Harvest;
use App\Models\Inspection;
use App\Services\GradeRecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class InspectionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Inspection::class);

        $inspections = Inspection::with(['harvest.field.farmer', 'inspector', 'officer.user'])
            ->forUser($request->user())
            ->when($request->filled('grade'), fn ($q) => $q->where('grade', $request->string('grade')->toString()))
            ->latest('inspected_at')
            ->paginate(15)
            ->withQueryString();

        return view('inspections.index', compact('inspections'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Inspection::class);

        $harvests = Harvest::with(['field.farmer', 'inspections'])
            ->latest('harvest_date')
            ->get();

        $selectedHarvest = $request->filled('harvest_id')
            ? $harvests->firstWhere('id', $request->integer('harvest_id'))
            : $harvests->first();

        $gradeStandards = GradeStandard::where('is_active', true)
            ->orderBy('leaf_position')
            ->orderBy('grade')
            ->get();

        return view('inspections.form', compact('harvests', 'selectedHarvest', 'gradeStandards'));
    }

    public function store(Request $request, GradeRecommendationService $recommender): RedirectResponse
    {
        $this->authorize('create', Inspection::class);

        $validated = $request->validate([
            'harvest_id' => ['required', 'exists:harvests,id'],
            'inspected_at' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tobacco_condition' => ['required', Rule::in(['basah', 'kering'])],
            'items.*.leaf_position' => ['required', Rule::in(['wrapper', 'binder', 'filler'])],
            'items.*.grade' => ['nullable', Rule::in(['A', 'B', 'C', 'auto'])],
            'items.*.weight_kg' => ['required', 'numeric', 'min:0.1', 'max:100000'],
            'items.*.moisture_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.leaf_integrity' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.color' => ['nullable', 'string', 'max:50'],
            'items.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $uploadedPhotos = [];

        try {
            $result = DB::transaction(function () use ($request, $validated, $user, $recommender, &$uploadedPhotos): Harvest|RedirectResponse {
                $harvest = Harvest::lockForUpdate()->findOrFail($validated['harvest_id']);

                $currentSorted = (float) $harvest->inspections()->sum('weight_kg');
                $newWeight = collect($validated['items'])->sum(fn ($item) => (float) $item['weight_kg']);
                $totalAfter = $currentSorted + $newWeight;

                if ($totalAfter > (float) $harvest->weight_kg + 0.01) {
                    return back()
                        ->withInput()
                        ->withErrors(['items' => 'Total bobot sortasi ('.number_format($totalAfter, 2).' kg) melebihi bobot bruto setor ('.number_format((float) $harvest->weight_kg, 2).' kg).']);
                }

                foreach ($validated['items'] as $index => $item) {
                    $grade = $item['grade'] ?? null;
                    $moisture = isset($item['moisture_pct']) ? (float) $item['moisture_pct'] : null;
                    $integrity = isset($item['leaf_integrity']) ? (float) $item['leaf_integrity'] : null;

                    if (($grade === 'auto' || empty($grade)) && $moisture === null && $integrity === null) {
                        return back()
                            ->withInput()
                            ->withErrors(["items.{$index}.grade" => 'Isi kelembaban atau keutuhan daun jika memilih grade otomatis.']);
                    }
                }

                foreach ($validated['items'] as $index => $item) {
                    $photoFile = $request->file("items.{$index}.photo");
                    $photoPath = $photoFile ? $photoFile->store('inspections', 'public') : null;
                    if ($photoPath) {
                        $uploadedPhotos[] = $photoPath;
                    }

                    $grade = $item['grade'] ?? null;
                    if ($grade === 'auto' || empty($grade)) {
                        $grade = $recommender->recommend(
                            $harvest->warehouse_id,
                            $item['leaf_position'],
                            isset($item['moisture_pct']) ? (float) $item['moisture_pct'] : null,
                            isset($item['leaf_integrity']) ? (float) $item['leaf_integrity'] : null,
                        ) ?? 'C';
                    }

                    Inspection::create([
                        'warehouse_id' => $harvest->warehouse_id,
                        'harvest_id' => $harvest->id,
                        'officer_id' => $user->fieldOfficer?->id,
                        'inspector_id' => $user->id,
                        'inspected_at' => $validated['inspected_at'],
                        'tobacco_condition' => $item['tobacco_condition'],
                        'leaf_position' => $item['leaf_position'],
                        'grade' => $grade,
                        'weight_kg' => $item['weight_kg'],
                        'moisture_pct' => $item['moisture_pct'] ?? null,
                        'leaf_integrity' => $item['leaf_integrity'] ?? null,
                        'color' => $item['color'] ?? null,
                        'photo_path' => $photoPath,
                        'notes' => $item['notes'] ?? null,
                    ]);
                }

                return $harvest;
            });
        } catch (Throwable $e) {
            foreach ($uploadedPhotos as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        return redirect()->route('harvests.show', $result)->with('status', 'Hasil inspeksi & grading mutu berhasil disimpan.');
    }

    public function recommendGrade(Request $request, GradeRecommendationService $recommender): JsonResponse
    {
        $this->authorize('create', Inspection::class);

        $validated = $request->validate([
            'leaf_position' => ['required', Rule::in(['wrapper', 'binder', 'filler'])],
            'moisture_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'leaf_integrity' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $warehouseId = $request->user()->warehouse_id;
        if (! $warehouseId) {
            return response()->json(['recommended_grade' => null]);
        }

        $grade = $recommender->recommend(
            $warehouseId,
            $validated['leaf_position'],
            isset($validated['moisture_pct']) ? (float) $validated['moisture_pct'] : null,
            isset($validated['leaf_integrity']) ? (float) $validated['leaf_integrity'] : null,
        );

        return response()->json(['recommended_grade' => $grade]);
    }

    public function destroy(Inspection $inspection): RedirectResponse
    {
        $this->authorize('delete', $inspection);

        if ($inspection->photo_path) {
            Storage::disk('public')->delete($inspection->photo_path);
        }

        $harvest = $inspection->harvest;
        $inspection->delete();

        return redirect()->route('harvests.show', $harvest)->with('status', 'Baris inspeksi berhasil dihapus.');
    }
}
