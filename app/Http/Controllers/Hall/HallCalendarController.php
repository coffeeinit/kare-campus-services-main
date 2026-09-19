<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallBooking;
use App\Models\HallRoom;
use App\Services\Hall\HallAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HallCalendarController extends Controller
{
    public function index(): View
    {
        $rooms = HallRoom::query()->with('hall')->where('status', 'available')->orderBy('name')->get();
        return view('hall.calendar.index', compact('rooms'));
    }

    public function events(Request $request): JsonResponse
    {
        $data = $request->validate([
            'hall_room_id' => ['nullable', 'integer', 'exists:hall_rooms,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $bookings = HallBooking::query()->with(['room.hall'])
            ->whereIn('status', ['pending_approval', 'approved', 'confirmed'])
            ->when(isset($data['hall_room_id']), fn ($query) => $query->where('hall_room_id', (int) $data['hall_room_id']))
            ->when(isset($data['from']), fn ($query) => $query->where('ends_at', '>=', (string) $data['from']))
            ->when(isset($data['to']), fn ($query) => $query->where('starts_at', '<=', (string) $data['to']))
            ->orderBy('starts_at')->limit(500)->get();
        return response()->json($bookings->map(fn (HallBooking $booking): array => [
            'id' => $booking->id,
            'title' => $booking->event_name.' ('.$booking->room->name.')',
            'start' => $booking->starts_at,
            'end' => $booking->ends_at,
            'status' => $booking->status,
            'url' => route('halls.bookings.show', $booking),
        ]));
    }

    public function checkAvailability(Request $request, HallAvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'hall_room_id' => ['required', 'integer', 'exists:hall_rooms,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'exclude_booking_id' => ['nullable', 'integer', 'exists:hall_bookings,id'],
        ]);
        $room = HallRoom::query()->findOrFail((int) $data['hall_room_id']);
        $available = $availability->isAvailable($room, (string) $data['starts_at'], (string) $data['ends_at'], isset($data['exclude_booking_id']) ? (int) $data['exclude_booking_id'] : null);
        return response()->json(['available' => $available]);
    }
}
