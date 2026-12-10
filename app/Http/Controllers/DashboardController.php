<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Models\Field;
use App\Models\Harvest;
use App\Models\Inspection;
use App\Models\PlantingSchedule;
use App\Models\Season;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $stats = [
            'farmers' => Farmer::forUser($user)->where('status', 'aktif')->count(),
            'pendingFarmers' => Farmer::forUser($user)->whereIn('status', ['menunggu_verifikasi', 'menunggu_persetujuan'])->count(),
            'fields' => Field::forUser($user)->where('status', 'disetujui')->count(),
            'pendingFields' => Field::forUser($user)->where('status', 'menunggu_verifikasi')->count(),
            'harvestWeight' => (float) Harvest::forUser($user)
                ->whereMonth('harvest_date', now()->month)
                ->whereYear('harvest_date', now()->year)
                ->sum('weight_kg'),
            'overdueSchedules' => PlantingSchedule::forUser($user)
                ->whereNull('actual_date')
                ->whereDate('planned_date', '<', today())
                ->count(),
            'activeWarehouses' => $user->isRole('admin_operator') ? Warehouse::count() : 0,
        ];

        $recentHarvests = Harvest::with(['field.farmer', 'field.variety', 'inspections'])
            ->forUser($user)
            ->latest('harvest_date')
            ->limit(5)
            ->get();

        $recentInspections = Inspection::with(['harvest.field.farmer', 'inspector', 'officer.user'])
            ->forUser($user)
            ->latest('inspected_at')
            ->limit(5)
            ->get();

        $supplyByStage = Harvest::forUser($user)
            ->selectRaw('leaf_stage, SUM(weight_kg) as total')
            ->groupBy('leaf_stage')
            ->pluck('total', 'leaf_stage')
            ->toArray();

        $supplyByDistrict = Harvest::forUser($user)
            ->join('fields', 'harvests.field_id', '=', 'fields.id')
            ->leftJoin('districts', 'fields.district_id', '=', 'districts.id')
            ->selectRaw("COALESCE(districts.name, 'Belum Ditentukan') as district_name, SUM(harvests.weight_kg) as total")
            ->groupBy('districts.name')
            ->orderByDesc('total')
            ->get();

        $supplyByVariety = Harvest::forUser($user)
            ->join('fields', 'harvests.field_id', '=', 'fields.id')
            ->leftJoin('varieties', 'fields.variety_id', '=', 'varieties.id')
            ->selectRaw("COALESCE(varieties.name, 'Tanpa Varietas') as variety_name, SUM(harvests.weight_kg) as total")
            ->groupBy('varieties.name')
            ->orderByDesc('total')
            ->get();

        $supplyByGrade = Inspection::forUser($user)
            ->whereNotNull('grade')
            ->selectRaw('grade, SUM(weight_kg) as total')
            ->groupBy('grade')
            ->pluck('total', 'grade')
            ->toArray();

        $warehouseSummary = $user->isRole('admin_operator')
            ? Warehouse::with('district')
                ->withCount(['farmers', 'fields'])
                ->withSum('harvests', 'weight_kg')
                ->orderBy('name')
                ->get()
            : collect();

        $upcomingSchedules = PlantingSchedule::with('field.farmer')
            ->forUser($user)
            ->whereNull('actual_date')
            ->orderBy('planned_date')
            ->limit(5)
            ->get();

        $activeSeason = Season::where('is_active', true)->first();

        return view('dashboard.index', compact(
            'stats',
            'recentHarvests',
            'recentInspections',
            'supplyByStage',
            'supplyByDistrict',
            'supplyByVariety',
            'supplyByGrade',
            'warehouseSummary',
            'upcomingSchedules',
            'activeSeason',
        ));
    }
}
