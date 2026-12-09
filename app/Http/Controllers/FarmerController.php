<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Farmer;
use App\Models\StatusLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FarmerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Farmer::class);

        $user = $request->user();

        $farmers = Farmer::with(['district', 'user', 'warehouse'])
            ->withCount('fields')
            ->forUser($user)
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function ($q) use ($search): void {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('farmers.index', compact('farmers'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Farmer::class);

        $user = $request->user();
        $districts = $user->isRole('petugas_lapangan') && $user->fieldOfficer?->district_id
            ? District::where('id', $user->fieldOfficer->district_id)->get()
            : District::orderBy('name')->get();

        return view('farmers.form', [
            'farmer' => new Farmer,
            'districts' => $districts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Farmer::class);

        $user = $request->user();

        $validated = $request->validate([
            'district_id' => ['required', 'exists:districts,id'],
            'full_name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'digits:16'],
            'email' => ['nullable', 'email', 'max:255', 'unique:farmers,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
        ]);

        if ($user->isRole('petugas_lapangan') && $user->fieldOfficer?->district_id) {
            $validated['district_id'] = $user->fieldOfficer->district_id;
        }

        $farmer = DB::transaction(function () use ($user, $validated): Farmer {
            $code = Farmer::generateCode();
            $status = $user->isRole('admin_gudang') ? 'aktif' : 'menunggu_persetujuan';

            $farmer = Farmer::create([
                'warehouse_id' => $user->warehouse_id,
                'user_id' => null,
                'district_id' => $validated['district_id'],
                'code' => $code,
                'nik' => $validated['nik'] ?: null,
                'full_name' => $validated['full_name'],
                'email' => ! empty($validated['email']) ? strtolower($validated['email']) : null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'status' => $status,
            ]);

            StatusLog::log($farmer, $status, 'Profil petani didaftarkan oleh '.$user->name, $user->id);

            return $farmer;
        });

        return redirect()->route('farmers.show', $farmer)->with('status', 'Data petani mitra berhasil disimpan.');
    }

    public function show(Farmer $farmer): View
    {
        $this->authorize('view', $farmer);

        $farmer->load(['district', 'user', 'warehouse', 'fields.variety', 'fields.season', 'statusLogs.user']);

        return view('farmers.show', compact('farmer'));
    }

    public function edit(Request $request, Farmer $farmer): View
    {
        $this->authorize('update', $farmer);

        $user = $request->user();
        $districts = $user->isRole('petugas_lapangan') && $user->fieldOfficer?->district_id
            ? District::where('id', $user->fieldOfficer->district_id)->get()
            : District::orderBy('name')->get();

        return view('farmers.form', compact('farmer', 'districts'));
    }

    public function update(Request $request, Farmer $farmer): RedirectResponse
    {
        $this->authorize('update', $farmer);

        $user = $request->user();

        $validated = $request->validate([
            'district_id' => ['required', 'exists:districts,id'],
            'full_name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'digits:16'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('farmers', 'email')->ignore($farmer->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
        ]);

        if ($user->isRole('petugas_lapangan') && $user->fieldOfficer?->district_id) {
            $validated['district_id'] = $user->fieldOfficer->district_id;
        }

        $payload = [
            'district_id' => $validated['district_id'],
            'full_name' => $validated['full_name'],
            'email' => ! empty($validated['email']) ? strtolower($validated['email']) : null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ];

        if (! empty($validated['nik'])) {
            $payload['nik'] = $validated['nik'];
        }

        $farmer->update($payload);

        return redirect()->route('farmers.show', $farmer)->with('status', 'Data petani mitra berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Farmer $farmer): RedirectResponse
    {
        $this->authorize('approve', $farmer);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['aktif', 'ditolak', 'nonaktif'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['status'] === 'ditolak' && empty(trim((string) ($validated['note'] ?? '')))) {
            return back()->withErrors(['note' => 'Alasan penolakan wajib diisi.']);
        }

        DB::transaction(function () use ($request, $farmer, $validated): void {
            $farmer->update(['status' => $validated['status']]);

            if ($farmer->user) {
                $farmer->user->update(['status' => $validated['status']]);
            }

            StatusLog::log($farmer, $validated['status'], $validated['note'] ?? null, $request->user()->id);
        });

        return redirect()->route('farmers.show', $farmer)->with('status', 'Status petani berhasil diperbarui.');
    }

    public function destroy(Farmer $farmer): RedirectResponse
    {
        $this->authorize('delete', $farmer);

        $farmer->load(['fields.harvests.inspections']);
        $photoPaths = [];

        foreach ($farmer->fields as $field) {
            if ($field->photo_path) {
                $photoPaths[] = $field->photo_path;
            }
            foreach ($field->harvests as $harvest) {
                foreach ($harvest->inspections as $inspection) {
                    if ($inspection->photo_path) {
                        $photoPaths[] = $inspection->photo_path;
                    }
                }
            }
        }

        $farmer->delete();

        foreach ($photoPaths as $path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('farmers.index')->with('status', 'Data petani berhasil dihapus.');
    }
}
