<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Farmer;
use App\Models\FieldOfficer;
use App\Models\StatusLog;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $actor = $request->user();

        $usersQuery = User::with(['warehouse', 'fieldOfficer.district', 'farmer'])
            ->orderByRaw("CASE WHEN status = 'menunggu_persetujuan' THEN 0 ELSE 1 END")
            ->orderBy('name');

        if ($actor->isRole('admin_operator')) {
            $usersQuery->where(function ($query): void {
                $query->where('role', 'admin_gudang')
                    ->orWhere('status', 'menunggu_persetujuan');
            });
        } elseif ($actor->isRole('admin_gudang')) {
            $usersQuery->where('warehouse_id', $actor->warehouse_id)
                ->where('role', 'petugas_lapangan');
        }

        $users = $usersQuery->paginate(15)->withQueryString();
        $warehouses = Warehouse::orderBy('name')->get();
        $districts = District::orderBy('name')->get();

        return view('users.index', compact('users', 'warehouses', 'districts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $actor = $request->user();

        if ($actor->isRole('admin_gudang') && $request->filled('warehouse_id') && (int) $request->input('warehouse_id') !== $actor->warehouse_id) {
            abort(403, 'Anda tidak berwenang membuat akun untuk gudang lain.');
        }

        $allowedRoles = $actor->isRole('admin_operator')
            ? ['admin_gudang']
            : ['petugas_lapangan'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'password' => ['nullable', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'role' => ['required', Rule::in($allowedRoles)],
            'warehouse_id' => [
                Rule::requiredIf($actor->isRole('admin_operator')),
                'nullable',
                Rule::exists('warehouses', 'id')->whereNull('deleted_at'),
            ],
            'district_id' => ['nullable', Rule::exists('districts', 'id')->whereNull('deleted_at')],
            'employee_no' => ['nullable', 'string', 'max:30', 'unique:field_officers,employee_no'],
        ]);

        $warehouseId = $actor->isRole('admin_gudang')
            ? $actor->warehouse_id
            : (int) $validated['warehouse_id'];

        DB::transaction(function () use ($actor, $validated, $warehouseId): void {
            $email = strtolower($validated['email']);
            $trashedUser = User::onlyTrashed()->where('email', $email)->first();

            if ($trashedUser) {
                $trashedUser->restore();
                $trashedUser->forceFill([
                    'warehouse_id' => $warehouseId,
                    'name' => $validated['name'],
                    'password' => ($validated['password'] ?? null) ?: null,
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'role' => $validated['role'],
                    'status' => 'aktif',
                    'rejection_reason' => null,
                    'created_by' => $actor->id,
                    'approved_by' => $actor->id,
                ])->save();
                $newUser = $trashedUser;
            } else {
                $newUser = User::create([
                    'warehouse_id' => $warehouseId,
                    'name' => $validated['name'],
                    'email' => $email,
                    'password' => ($validated['password'] ?? null) ?: null,
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'role' => $validated['role'],
                    'status' => 'aktif',
                    'created_by' => $actor->id,
                    'approved_by' => $actor->id,
                ]);
            }

            if ($validated['role'] === 'petugas_lapangan') {
                FieldOfficer::updateOrCreate(
                    ['user_id' => $newUser->id],
                    [
                        'warehouse_id' => $warehouseId,
                        'district_id' => $validated['district_id'] ?? null,
                        'employee_no' => ($validated['employee_no'] ?? null) ?: ('PL-'.str_pad((string) $newUser->id, 4, '0', STR_PAD_LEFT)),
                        'phone' => $validated['phone'] ?? null,
                    ]
                );
            }

            if ($validated['role'] === 'petani') {
                $existingFarmer = Farmer::withoutGlobalScopes()
                    ->where(function ($q) use ($newUser): void {
                        $q->where('user_id', $newUser->id)
                            ->orWhere(function ($sub) use ($newUser): void {
                                $sub->where('email', $newUser->email)->whereNull('user_id');
                            });
                    })
                    ->first();

                if ($existingFarmer) {
                    $existingFarmer->update([
                        'warehouse_id' => $warehouseId,
                        'user_id' => $newUser->id,
                        'district_id' => $validated['district_id'] ?? $existingFarmer->district_id,
                        'status' => 'aktif',
                    ]);
                } else {
                    Farmer::create([
                        'warehouse_id' => $warehouseId,
                        'user_id' => $newUser->id,
                        'district_id' => $validated['district_id'] ?? null,
                        'code' => Farmer::generateCode(),
                        'full_name' => $newUser->name,
                        'email' => $newUser->email,
                        'phone' => $newUser->phone,
                        'address' => $newUser->address,
                        'status' => 'aktif',
                    ]);
                }
            }

            StatusLog::log($newUser, 'aktif', 'Akun dibuat dan diaktifkan oleh '.$actor->name, $actor->id);
        });

        return redirect()->route('users.index')->with('status', 'Akun pengguna berhasil dibuat.');
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $actor = $request->user();

        if ($actor->isRole('admin_gudang') && $request->filled('warehouse_id') && (int) $request->input('warehouse_id') !== $actor->warehouse_id) {
            abort(403, 'Anda tidak berwenang mengelola pengguna untuk gudang lain.');
        }

        $allowedRoles = match (true) {
            $actor->isRole('admin_operator') && $user->status === 'menunggu_persetujuan' => ['admin_gudang', 'petugas_lapangan', 'petani'],
            $actor->isRole('admin_operator') => ['admin_gudang'],
            default => ['petugas_lapangan'],
        };

        $validated = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'deactivate'])],
            'role' => ['nullable', Rule::in($allowedRoles)],
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->whereNull('deleted_at')],
            'district_id' => ['nullable', Rule::exists('districts', 'id')->whereNull('deleted_at')],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['action'] === 'reject' && empty(trim((string) ($validated['rejection_reason'] ?? '')))) {
            return back()->withErrors(['rejection_reason' => 'Alasan penolakan wajib diisi.']);
        }

        $targetRole = $validated['role'] ?? $user->role;
        $targetWarehouseId = $actor->isRole('admin_gudang')
            ? $actor->warehouse_id
            : ($validated['warehouse_id'] ?? $user->warehouse_id);

        if ($validated['action'] === 'approve' && $targetRole !== 'admin_operator' && ! $targetWarehouseId) {
            return back()->withErrors(['warehouse_id' => 'Gudang mitra wajib dipilih saat menyetujui akun.']);
        }

        DB::transaction(function () use ($actor, $user, $validated, $targetRole, $targetWarehouseId): void {
            if ($validated['action'] === 'approve') {
                $user->update([
                    'warehouse_id' => $targetWarehouseId,
                    'role' => $targetRole,
                    'status' => 'aktif',
                    'rejection_reason' => null,
                    'approved_by' => $actor->id,
                ]);

                if ($targetRole === 'petugas_lapangan') {
                    FieldOfficer::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'warehouse_id' => $targetWarehouseId,
                            'district_id' => $validated['district_id'] ?? $user->fieldOfficer?->district_id,
                            'employee_no' => $user->fieldOfficer?->employee_no ?? ('PL-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT)),
                            'phone' => $user->phone,
                        ]
                    );
                }

                if ($targetRole === 'petani') {
                    $farmer = Farmer::withoutGlobalScopes()
                        ->where(function ($q) use ($user): void {
                            $q->where('user_id', $user->id)
                                ->orWhere(function ($sub) use ($user): void {
                                    $sub->where('email', $user->email)->whereNull('user_id');
                                });
                        })
                        ->first();

                    if ($farmer) {
                        $farmer->update([
                            'warehouse_id' => $targetWarehouseId,
                            'user_id' => $user->id,
                            'district_id' => $validated['district_id'] ?? $farmer->district_id,
                            'status' => 'aktif',
                        ]);
                    } else {
                        Farmer::create([
                            'warehouse_id' => $targetWarehouseId,
                            'user_id' => $user->id,
                            'district_id' => $validated['district_id'] ?? null,
                            'code' => Farmer::generateCode(),
                            'full_name' => $user->name,
                            'email' => $user->email,
                            'phone' => $user->phone,
                            'address' => $user->address,
                            'status' => 'aktif',
                        ]);
                    }
                }

                StatusLog::log($user, 'aktif', 'Akun disetujui oleh '.$actor->name, $actor->id);
            } elseif ($validated['action'] === 'reject') {
                $user->update([
                    'status' => 'ditolak',
                    'rejection_reason' => $validated['rejection_reason'],
                    'approved_by' => $actor->id,
                ]);

                if ($user->farmer) {
                    $user->farmer->update(['status' => 'ditolak']);
                }

                StatusLog::log($user, 'ditolak', $validated['rejection_reason'], $actor->id);
            } else {
                $user->update([
                    'status' => 'nonaktif',
                ]);

                if ($user->farmer) {
                    $user->farmer->update(['status' => 'nonaktif']);
                }

                StatusLog::log($user, 'nonaktif', 'Akun dinonaktifkan oleh '.$actor->name, $actor->id);
            }
        });

        return redirect()->route('users.index')->with('status', 'Status akun pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        DB::transaction(function () use ($user): void {
            $user->farmer()->withoutGlobalScopes()->update(['user_id' => null]);
            $user->delete();
        });

        return redirect()->route('users.index')->with('status', 'Akun pengguna berhasil diarsipkan. Riwayat transaksi yang sudah tercatat tetap aman tersimpan.');
    }
}
