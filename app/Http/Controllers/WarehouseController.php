<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'district_id' => ['nullable', Rule::exists('districts', 'id')->whereNull('deleted_at')],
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
            'district_id' => ['nullable', Rule::exists('districts', 'id')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
        ]);

        $warehouse->update($validated);

        return redirect()->route('warehouses.index')->with('status', 'Gudang mitra berhasil diperbarui.');
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('delete', $warehouse);

        $warehouse->delete();

        return redirect()->route('warehouses.index')->with('status', 'Gudang mitra berhasil diarsipkan. Riwayat transaksi terkait tetap aman tersimpan.');
    }
}
