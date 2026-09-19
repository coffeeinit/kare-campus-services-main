<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallAmenity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HallAmenityController extends Controller
{
    public function index(): View
    {
        $amenities = HallAmenity::query()->where('is_active', true)->orderBy('name')->paginate(20);
        return view('hall.amenities.index', compact('amenities'));
    }

    public function adminIndex(): View
    {
        $amenities = HallAmenity::query()->latest('id')->paginate(20);
        return view('hall.master.amenities', compact('amenities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'default_price' => ['nullable', 'numeric', 'min:0'],
        ]);
        HallAmenity::create($data + ['is_active' => true]);
        return back()->with('status', 'Amenity created.');
    }

    public function update(Request $request, HallAmenity $amenity): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'default_price' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $amenity->update($data);
        return back()->with('status', 'Amenity updated.');
    }

    public function destroy(HallAmenity $amenity): RedirectResponse
    {
        $amenity->update(['is_active' => false]);
        return back()->with('status', 'Amenity deactivated.');
    }
}

