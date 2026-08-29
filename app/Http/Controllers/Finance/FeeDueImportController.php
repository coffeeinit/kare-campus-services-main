<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\FeeDueImport;
use App\Services\Finance\FeeDueImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeDueImportController extends Controller
{
    public function create(): View
    {
        return view('finance.dues.import', ['periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get()]);
    }

    public function store(Request $request, FeeDueImportService $service): RedirectResponse
    {
        $data = $request->validate(['academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'], 'source_type' => ['required', 'string', 'max:60'], 'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240']]);
        $import = $service->import($data['file'], (int) $data['academic_period_id'], (int) $request->user()->id, $data['source_type']);
        return redirect()->route('finance.dues.import.show', $import)->with('status', 'Fee import processed.');
    }

    public function show(FeeDueImport $import): View
    {
        return view('finance.dues.import-show', ['import' => $import->load(['academicPeriod', 'creator'])]);
    }
}
