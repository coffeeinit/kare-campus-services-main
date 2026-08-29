<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\HostelBed;
use App\Models\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelMasterDataController extends Controller
{
    public function hostels(): View
    {
        return view('hostel.master.hostels', ['hostels' => Hostel::query()->with('institution')->withCount('rooms')->latest('id')->paginate(20), 'institutions' => Institution::query()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function storeHostel(Request $request): RedirectResponse
    {
        $data = $request->validate(['institution_id' => ['required', 'integer', 'exists:institutions,id'], 'code' => ['required', 'string', 'max:50'], 'name' => ['required', 'string', 'max:180'], 'gender_policy' => ['nullable', 'string', 'max:30']]);
        Hostel::create($data + ['is_active' => true]);
        return back()->with('status', 'Hostel created.');
    }

    public function rooms(): View
    {
        return view('hostel.master.rooms', ['rooms' => HostelRoom::query()->with(['hostel', 'beds'])->latest('id')->paginate(20), 'hostels' => Hostel::query()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $data = $request->validate(['hostel_id' => ['required', 'integer', 'exists:hostels,id'], 'block' => ['nullable', 'string', 'max:80'], 'room_number' => ['required', 'string', 'max:50'], 'capacity' => ['required', 'integer', 'min:1', 'max:100']]);
        $room = HostelRoom::create($data + ['status' => 'available']);
        for ($i = 1; $i <= (int) $room->capacity; $i++) {
            $room->beds()->create(['bed_number' => (string) $i, 'status' => 'available']);
        }
        return back()->with('status', 'Room and beds created.');
    }

    public function updateBed(Request $request, HostelBed $bed): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:available,maintenance,closed']]);
        if ($data['status'] !== 'available' && $bed->allocations()->where('status', 'active')->exists()) {
            return back()->withErrors(['status' => 'An actively allocated bed must be released before it can be closed or placed in maintenance.']);
        }
        $bed->update($data);
        return back()->with('status', 'Bed status updated.');
    }

    public function updateRoom(Request $request, HostelRoom $room): RedirectResponse
    {
        $data = $request->validate(['block' => ['nullable', 'string', 'max:80'], 'room_number' => ['required', 'string', 'max:50'], 'status' => ['required', 'in:available,maintenance,closed']]);
        $room->update($data);
        return back()->with('status', 'Room updated.');
    }
}
