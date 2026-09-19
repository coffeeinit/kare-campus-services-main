<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use App\Models\HallRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HallRoomController extends Controller
{
    public function index(): View
    {
        $rooms = HallRoom::query()->with('hall')->where('status', 'available')->orderBy('name')->paginate(20);
        return view('hall.rooms.index', compact('rooms'));
    }

    public function show(HallRoom $room): View
    {
        $room->load(['hall', 'amenities', 'pricing']);
        return view('hall.rooms.show', compact('room'));
    }

    public function indexForHall(Hall $hall): View
    {
        $rooms = HallRoom::query()->where('hall_id', $hall->id)->orderBy('name')->paginate(20);
        return view('hall.master.rooms', ['hall' => $hall, 'rooms' => $rooms]);
    }

    public function createForHall(Hall $hall): View
    {
        $rooms = HallRoom::query()->where('hall_id', $hall->id)->orderBy('name')->paginate(20);
        return view('hall.master.rooms', ['hall' => $hall, 'rooms' => $rooms]);
    }

    public function storeForHall(Request $request, Hall $hall): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'block_or_floor' => ['nullable', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'description' => ['nullable', 'string'],
        ]);
        $hall->rooms()->create($data + ['status' => 'available']);
        return back()->with('status', 'Room created.');
    }

    public function edit(HallRoom $room): View
    {
        $room->load('hall');
        $rooms = HallRoom::query()->where('hall_id', $room->hall_id)->orderBy('name')->paginate(20);
        return view('hall.master.rooms', ['hall' => $room->hall, 'rooms' => $rooms, 'editing' => $room]);
    }

    public function update(Request $request, HallRoom $room): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'block_or_floor' => ['nullable', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:available,maintenance,closed'],
        ]);
        $room->update($data);
        return back()->with('status', 'Room updated.');
    }

    public function destroy(HallRoom $room): RedirectResponse
    {
        if ($room->bookings()->whereIn('status', ['pending_approval', 'approved', 'confirmed'])->exists()) {
            return back()->withErrors(['room' => 'This room has active bookings and cannot be deleted.']);
        }
        $hallId = $room->hall_id;
        $room->delete();
        return redirect()->route('halls.admin.halls.rooms.index', $hallId)->with('status', 'Room deleted.');
    }
}

