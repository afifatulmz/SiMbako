<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Warehouse::class);

        $warehouses = Warehouse::with('district')
            ->withCount(['users', 'farmers', 'fields', 'harvests'])
            ->orderBy('name')
            ->get();

        $districts = District::orderBy('name')->get();

        return view('warehouses.index', compact('warehouses', 'districts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:warehouses,code'],
            'name' => ['required', 'string', 'max:255'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
        ]);

        Warehouse::create($validated);

        return redirect()->route('warehouses.index')->with('status', 'Gudang mitra berhasil ditambahkan.');
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('update', $warehouse);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:warehouses,code,'.$warehouse->id],
            'name' => ['required', 'string', 'max:255'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
        ]);

        $warehouse->update($validated);

        return redirect()->route('warehouses.index')->with('status', 'Gudang mitra berhasil diperbarui.');
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('delete', $warehouse);

        $hasRelations = $warehouse->users()->exists()
            || $warehouse->farmers()->withoutGlobalScopes()->exists()
            || $warehouse->fields()->withoutGlobalScopes()->exists()
            || $warehouse->harvests()->withoutGlobalScopes()->exists()
            || $warehouse->varieties()->withoutGlobalScopes()->exists()
            || $warehouse->gradeStandards()->withoutGlobalScopes()->exists();

        if ($hasRelations) {
            return back()->withErrors([
                'warehouse' => 'Gudang tidak dapat dihapus karena masih memiliki data pengguna, petani, lahan, panen, varietas, atau standar grade terkait.',
            ]);
        }

        $warehouse->delete();

        return redirect()->route('warehouses.index')->with('status', 'Gudang mitra berhasil dihapus.');
    }
}
