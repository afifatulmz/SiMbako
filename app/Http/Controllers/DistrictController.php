<?php

namespace App\Http\Controllers;

use App\Models\District;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DistrictController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', District::class);

        $districts = District::withCount(['warehouses', 'farmers', 'fields', 'fieldOfficers'])
            ->orderBy('name')
            ->get();

        return view('districts.index', compact('districts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', District::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:districts,name'],
        ]);

        District::create($validated);

        return redirect()->route('districts.index')->with('status', 'Kecamatan berhasil ditambahkan.');
    }

    public function update(Request $request, District $district): RedirectResponse
    {
        $this->authorize('update', $district);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:districts,name,'.$district->id],
        ]);

        $district->update($validated);

        return redirect()->route('districts.index')->with('status', 'Kecamatan berhasil diperbarui.');
    }

    public function destroy(District $district): RedirectResponse
    {
        $this->authorize('delete', $district);

        $hasRelations = $district->warehouses()->exists()
            || $district->farmers()->withoutGlobalScopes()->exists()
            || $district->fields()->withoutGlobalScopes()->exists()
            || $district->fieldOfficers()->withoutGlobalScopes()->exists();

        if ($hasRelations) {
            return back()->withErrors([
                'district' => 'Kecamatan tidak dapat dihapus karena masih digunakan oleh data gudang, petugas, petani, atau lahan.',
            ]);
        }

        $district->delete();

        return redirect()->route('districts.index')->with('status', 'Kecamatan berhasil dihapus.');
    }
}
