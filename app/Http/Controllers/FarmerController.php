<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Farmer;
use App\Models\StatusLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            ->when($user->isRole('admin_gudang'), fn ($query) => $query->where('warehouse_id', $user->warehouse_id))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function ($q) use ($search): void {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByRaw("CASE WHEN status IN ('menunggu_verifikasi', 'menunggu_persetujuan') THEN 0 ELSE 1 END")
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
            'district_id' => ['required', Rule::exists('districts', 'id')->whereNull('deleted_at')],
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
            $status = $user->isRole('petugas_lapangan') ? 'menunggu_verifikasi' : 'aktif';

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
            'district_id' => ['required', Rule::exists('districts', 'id')->whereNull('deleted_at')],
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

    public function updateStatus(Request $request, int $farmer): RedirectResponse
    {
        $farmerModel = Farmer::withoutGlobalScopes()->findOrFail($farmer);

        $this->authorize('approve', $farmerModel);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['aktif', 'ditolak', 'nonaktif'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if (
            $validated['status'] !== 'nonaktif'
            && ! in_array($farmerModel->status, ['menunggu_verifikasi', 'menunggu_persetujuan'], true)
        ) {
            return back()->withErrors([
                'status' => 'Pengajuan petani ini sudah terverifikasi atau diproses sebelumnya.',
            ]);
        }

        if ($validated['status'] === 'ditolak' && empty(trim((string) ($validated['note'] ?? '')))) {
            return back()->withErrors(['note' => 'Alasan penolakan wajib diisi.']);
        }

        DB::transaction(function () use ($request, $farmerModel, $validated): void {
            $farmerModel->update(['status' => $validated['status']]);

            if ($farmerModel->user) {
                $farmerModel->user->update([
                    'warehouse_id' => $farmerModel->warehouse_id,
                    'status' => $validated['status'],
                    'approved_by' => $request->user()->id,
                    'rejection_reason' => $validated['status'] === 'ditolak' ? ($validated['note'] ?? null) : null,
                ]);
            }

            StatusLog::log($farmerModel, $validated['status'], $validated['note'] ?? null, $request->user()->id);
        });

        if ($request->input('redirect_to') === 'index') {
            return redirect()->route('farmers.index')->with('status', 'Status petani berhasil diperbarui.');
        }

        return redirect()->route('farmers.show', $farmerModel)->with('status', 'Status petani berhasil diperbarui.');
    }

    public function destroy(Farmer $farmer): RedirectResponse
    {
        $this->authorize('delete', $farmer);

        $farmer->delete();

        return redirect()->route('farmers.index')->with('status', 'Data petani berhasil diarsipkan. Riwayat lahan dan panen tetap aman tersimpan.');
    }
}
