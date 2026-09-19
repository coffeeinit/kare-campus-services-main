<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallPricing;
use App\Models\HallRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HallPricingController extends Controller
{
    public function index(): View
    {
        // Pricing is kept for informational records only — bookings are free.
        $pricing = HallPricing::query()->with('room.hall')->latest('id')->paginate(20);
        $rooms = HallRoom::query()->with('hall')->orderBy('name')->get();
        return view('hall.master.pricing', compact('pricing', 'rooms'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hall_room_id' => ['required', 'integer', 'exists:hall_rooms,id'],
            'label' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'min:0'],
            'billing_mode' => ['required', 'in:flat,per_hour,per_day'],
        ]);
        HallPricing::create($data + ['is_active' => true]);
        return back()->with('status', 'Pricing record stored (informational — bookings remain free).');
    }

    public function update(Request $request, HallPricing $pricing): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'min:0'],
            'billing_mode' => ['required', 'in:flat,per_hour,per_day'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $pricing->update($data);
        return back()->with('status', 'Pricing record updated.');
    }

    public function destroy(HallPricing $pricing): RedirectResponse
    {
        $pricing->delete();
        return back()->with('status', 'Pricing record deleted.');
    }
}

