<?php

namespace App\Http\Controllers;

use App\Models\GradeStandard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GradeStandardController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', GradeStandard::class);

        $gradeStandards = GradeStandard::orderBy('leaf_position')
            ->orderBy('grade')
            ->get();

        return view('grade-standards.index', compact('gradeStandards'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', GradeStandard::class);

        $warehouseId = $request->user()->warehouse_id;

        $validated = $request->validate([
            'leaf_position' => ['required', Rule::in(['wrapper', 'binder', 'filler'])],
            'grade' => [
                'required',
                Rule::in(['A', 'B', 'C']),
                Rule::unique('grade_standards', 'grade')
                    ->where('warehouse_id', $warehouseId)
                    ->where('leaf_position', $request->input('leaf_position')),
            ],
            'min_moisture' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'max_moisture' => ['nullable', 'numeric', 'min:0', 'max:100', Rule::when($request->filled('min_moisture'), ['gte:min_moisture'])],
            'min_integrity' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'color_criteria' => ['nullable', 'string', 'max:100'],
            'reference_price_per_kg' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        GradeStandard::create([
            ...$validated,
            'warehouse_id' => $warehouseId,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('grade-standards.index')->with('status', 'Standar grade mutu berhasil ditambahkan.');
    }

    public function update(Request $request, GradeStandard $gradeStandard): RedirectResponse
    {
        $this->authorize('update', $gradeStandard);

        $validated = $request->validate([
            'leaf_position' => ['required', Rule::in(['wrapper', 'binder', 'filler'])],
            'grade' => [
                'required',
                Rule::in(['A', 'B', 'C']),
                Rule::unique('grade_standards', 'grade')
                    ->where('warehouse_id', $gradeStandard->warehouse_id)
                    ->where('leaf_position', $request->input('leaf_position'))
                    ->ignore($gradeStandard->id),
            ],
            'min_moisture' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'max_moisture' => ['nullable', 'numeric', 'min:0', 'max:100', Rule::when($request->filled('min_moisture'), ['gte:min_moisture'])],
            'min_integrity' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'color_criteria' => ['nullable', 'string', 'max:100'],
            'reference_price_per_kg' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $gradeStandard->update([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return redirect()->route('grade-standards.index')->with('status', 'Standar grade mutu berhasil diperbarui.');
    }

    public function destroy(GradeStandard $gradeStandard): RedirectResponse
    {
        $this->authorize('delete', $gradeStandard);

        $gradeStandard->delete();

        return redirect()->route('grade-standards.index')->with('status', 'Standar grade mutu berhasil dihapus.');
    }
}
