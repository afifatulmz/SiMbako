<?php

namespace App\Http\Controllers;

use App\Exports\SupplyRecapExport;
use App\Models\District;
use App\Models\Harvest;
use App\Models\Season;
use App\Models\Warehouse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isRole('admin_operator', 'admin_gudang'), 403);
        $seasonId = $request->filled('season_id') ? $request->integer('season_id') : null;
        $districtId = $request->filled('district_id') ? $request->integer('district_id') : null;
        $warehouseId = $request->filled('warehouse_id') ? $request->integer('warehouse_id') : null;

        $harvests = Harvest::with(['field.district', 'field.farmer', 'field.variety', 'field.warehouse', 'season', 'inspections'])
            ->forUser($user)
            ->when($seasonId, fn ($q) => $q->where('season_id', $seasonId))
            ->when($districtId, fn ($q) => $q->whereHas('field', fn ($fq) => $fq->withTrashed()->where('district_id', $districtId)))
            ->when($warehouseId && $user->isRole('admin_operator'), fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->latest('harvest_date')
            ->paginate(20)
            ->withQueryString();

        $summaryByDistrict = Harvest::forUser($user)
            ->join('fields', 'harvests.field_id', '=', 'fields.id')
            ->leftJoin('districts', 'fields.district_id', '=', 'districts.id')
            ->when($seasonId, fn ($q) => $q->where('harvests.season_id', $seasonId))
            ->when($districtId, fn ($q) => $q->where('fields.district_id', $districtId))
            ->when($warehouseId && $user->isRole('admin_operator'), fn ($q) => $q->where('harvests.warehouse_id', $warehouseId))
            ->selectRaw("COALESCE(districts.name, 'Lainnya') as district_name, COUNT(harvests.id) as harvest_count, SUM(harvests.weight_kg) as total_weight")
            ->groupBy('districts.name')
            ->orderByDesc('total_weight')
            ->get();

        $seasons = Season::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $districts = District::orderBy('name')->get();
        $warehouses = $user->isRole('admin_operator') ? Warehouse::orderBy('name')->get() : collect();

        return view('reports.index', compact(
            'harvests',
            'summaryByDistrict',
            'seasons',
            'districts',
            'warehouses',
            'seasonId',
            'districtId',
            'warehouseId',
        ));
    }

    public function harvestPdf(Harvest $harvest): Response
    {
        $this->authorize('view', $harvest);

        $harvest->load([
            'field.farmer',
            'field.district',
            'field.variety',
            'field.warehouse.district',
            'season',
            'recorder',
            'inspections.inspector',
        ]);

        $pdf = Pdf::loadView('reports.harvest-note-pdf', compact('harvest'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('nota-panen-'.$harvest->note_number.'.pdf');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user->isRole('admin_operator', 'admin_gudang'), 403);

        $seasonId = $request->filled('season_id') ? $request->integer('season_id') : null;
        $districtId = $request->filled('district_id') ? $request->integer('district_id') : null;
        $warehouseId = $request->filled('warehouse_id') ? $request->integer('warehouse_id') : null;

        return Excel::download(
            new SupplyRecapExport($user, $seasonId, $districtId, $warehouseId),
            'rekap-pasokan-tembakau-'.now()->format('Ymd-His').'.xlsx'
        );
    }
}
