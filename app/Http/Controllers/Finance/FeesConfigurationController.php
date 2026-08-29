<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\FeeHead;
use App\Models\FeeSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeesConfigurationController extends Controller
{
    public function index(): View
    {
        return view('finance.configuration.index', ['heads' => FeeHead::query()->withCount('schedules')->orderBy('service_type')->orderBy('name')->get(), 'schedules' => FeeSchedule::query()->with(['feeHead', 'academicPeriod'])->latest('id')->paginate(30), 'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get()]);
    }

    public function updateHead(Request $request, FeeHead $head): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:60'], 'name' => ['required', 'string', 'max:180'], 'service_type' => ['required', 'string', 'max:60'], 'is_active' => ['boolean']]);
        $head->update($data + ['is_active' => $request->boolean('is_active')]);
        return back()->with('status', 'Shared fee head updated.');
    }

    public function updateSchedule(Request $request, FeeSchedule $schedule): RedirectResponse
    {
        $data = $request->validate(['fee_head_id' => ['required', 'integer', 'exists:fee_heads,id'], 'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'], 'institution_id' => ['nullable', 'integer', 'exists:institutions,id'], 'programme_id' => ['nullable', 'integer', 'exists:programmes,id'], 'amount' => ['required', 'numeric', 'min:0'], 'currency' => ['required', 'string', 'size:3'], 'is_active' => ['boolean']]);
        $schedule->update($data + ['is_active' => $request->boolean('is_active')]);
        return back()->with('status', 'Fee schedule updated.');
    }

    public function storeHead(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:60'], 'name' => ['required', 'string', 'max:180'], 'service_type' => ['required', 'string', 'max:60']]);
        FeeHead::create($data + ['is_active' => true]);
        return back()->with('status', 'Shared fee head created.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate(['fee_head_id' => ['required', 'integer', 'exists:fee_heads,id'], 'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'], 'institution_id' => ['nullable', 'integer', 'exists:institutions,id'], 'programme_id' => ['nullable', 'integer', 'exists:programmes,id'], 'amount' => ['required', 'numeric', 'min:0'], 'currency' => ['required', 'string', 'size:3']]);
        FeeSchedule::create($data + ['is_active' => true]);
        return back()->with('status', 'Shared fee schedule created.');
    }
}
