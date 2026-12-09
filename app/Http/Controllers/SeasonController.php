<?php

namespace App\Http\Controllers;

use App\Models\Season;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SeasonController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Season::class);

        $seasons = Season::withCount(['fields', 'harvests'])
            ->orderByDesc('start_date')
            ->get();

        return view('seasons.index', compact('seasons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Season::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = (bool) ($validated['is_active'] ?? false);

        DB::transaction(function () use ($validated, $isActive): void {
            if ($isActive) {
                Season::query()->update(['is_active' => false]);
            }

            Season::create([
                'name' => $validated['name'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'is_active' => $isActive,
            ]);
        });

        return redirect()->route('seasons.index')->with('status', 'Musim tanam berhasil ditambahkan.');
    }

    public function update(Request $request, Season $season): RedirectResponse
    {
        $this->authorize('update', $season);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = (bool) ($validated['is_active'] ?? false);

        DB::transaction(function () use ($season, $validated, $isActive): void {
            if ($isActive) {
                Season::where('id', '!=', $season->id)->update(['is_active' => false]);
            }

            $season->update([
                'name' => $validated['name'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'is_active' => $isActive,
            ]);
        });

        return redirect()->route('seasons.index')->with('status', 'Musim tanam berhasil diperbarui.');
    }

    public function destroy(Season $season): RedirectResponse
    {
        $this->authorize('delete', $season);

        if ($season->fields()->withoutGlobalScopes()->exists() || $season->harvests()->withoutGlobalScopes()->exists()) {
            return back()->withErrors([
                'season' => 'Musim tanam tidak dapat dihapus karena masih terhubung dengan data lahan atau setoran panen.',
            ]);
        }

        $season->delete();

        return redirect()->route('seasons.index')->with('status', 'Musim tanam berhasil dihapus.');
    }
}
