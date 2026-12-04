<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Models\Field;
use App\Models\Harvest;
use App\Models\Inspection;

class DashboardController extends Controller
{
    public function index()
    {
        // TODO: kaitkan dengan auth() setelah OAuth selesai.
        // Sementara dashboard menampilkan agregat seluruh gudang (mode demo).
        $stats = [
            'farmers'       => Farmer::count(),
            'fields'        => Field::where('status', 'disetujui')->count(),
            'pendingFields' => Field::where('status', 'menunggu_verifikasi')->count(),
            'harvestWeight' => (float) Harvest::whereMonth('harvest_date', now()->month)
                                             ->whereYear('harvest_date', now()->year)
                                             ->sum('weight_kg'),
        ];

        $recentHarvests = Harvest::with('field.farmer')
            ->latest('harvest_date')
            ->limit(5)
            ->get();

        $recentInspections = Inspection::with('harvest.field.farmer', 'officer')
            ->latest('inspected_at')
            ->limit(5)
            ->get();

        // Pasokan per petikan daun bulan ini (untuk grafik batang)
        $supplyByStage = Harvest::whereMonth('harvest_date', now()->month)
            ->whereYear('harvest_date', now()->year)
            ->selectRaw('leaf_stage, SUM(weight_kg) as total')
            ->groupBy('leaf_stage')
            ->pluck('total', 'leaf_stage')
            ->toArray();

        return view('dashboard.index', compact('stats', 'recentHarvests', 'recentInspections', 'supplyByStage'));
    }
}
