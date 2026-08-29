<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\FeeHead;
use App\Models\FeeSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelFeeConfigurationController extends Controller
{
    public function index(): View
    {
        return view('hostel.fees.configuration', ['heads' => FeeHead::query()->where('service_type', 'hostel')->withCount('schedules')->orderBy('name')->get(), 'schedules' => FeeSchedule::query()->whereHas('feeHead', fn ($q) => $q->where('service_type', 'hostel'))->with(['feeHead', 'academicPeriod'])->latest('id')->paginate(25), 'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get()]);
    }

    public function storeHead(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:60'], 'name' => ['required', 'string', 'max:180']]);
        FeeHead::create($data + ['service_type' => 'hostel', 'is_active' => true]);
        return back()->with('status', 'Hostel fee head created.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate(['fee_head_id' => ['required', 'integer', 'exists:fee_heads,id'], 'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'], 'amount' => ['required', 'numeric', 'min:0'], 'currency' => ['required', 'string', 'size:3']]);
        abort_unless(FeeHead::query()->whereKey($data['fee_head_id'])->where('service_type', 'hostel')->exists(), 422, 'The fee head is not a Hostel fee head.');
        FeeSchedule::create($data + ['is_active' => true]);
        return back()->with('status', 'Hostel fee schedule created.');
    }
}
