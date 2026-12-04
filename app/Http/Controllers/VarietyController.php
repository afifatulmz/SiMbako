<?php

namespace App\Http\Controllers;

use App\Models\Variety;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VarietyController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Variety::class);

        $varieties = Variety::withCount('fields')->orderBy('code')->get();

        return view('varieties.index', compact('varieties'));
    }

    public function create(): View
    {
        $this->authorize('create', Variety::class);

        return view('varieties.form', ['variety' => new Variety(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Variety::class);

        $warehouseId = $request->user()->warehouse_id;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('varieties', 'code')->where('warehouse_id', $warehouseId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'characteristics' => ['nullable', 'string'],
            'duration_days' => ['required', 'integer', 'min:30', 'max:365'],
            'ideal_conditions' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Variety::create([
            'warehouse_id' => $warehouseId,
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'characteristics' => $validated['characteristics'] ?? null,
            'duration_days' => $validated['duration_days'],
            'ideal_conditions' => $validated['ideal_conditions'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return redirect()->route('varieties.index')->with('status', 'Varietas tembakau berhasil ditambahkan.');
    }

    public function edit(Variety $variety): View
    {
        $this->authorize('update', $variety);

        return view('varieties.form', compact('variety'));
    }

    public function update(Request $request, Variety $variety): RedirectResponse
    {
        $this->authorize('update', $variety);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('varieties', 'code')
                    ->where('warehouse_id', $variety->warehouse_id)
                    ->ignore($variety->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'characteristics' => ['nullable', 'string'],
            'duration_days' => ['required', 'integer', 'min:30', 'max:365'],
            'ideal_conditions' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $variety->update([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'characteristics' => $validated['characteristics'] ?? null,
            'duration_days' => $validated['duration_days'],
            'ideal_conditions' => $validated['ideal_conditions'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return redirect()->route('varieties.index')->with('status', 'Varietas tembakau berhasil diperbarui.');
    }

    public function destroy(Variety $variety): RedirectResponse
    {
        $this->authorize('delete', $variety);

        $variety->delete();

        return redirect()->route('varieties.index')->with('status', 'Varietas tembakau berhasil dihapus.');
    }
}
