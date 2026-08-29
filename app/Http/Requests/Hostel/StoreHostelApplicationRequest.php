<?php

declare(strict_types=1);

namespace App\Http\Requests\Hostel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHostelApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hostel.booking.create') === true;
    }

    public function rules(): array
    {
        return [
            'booking_cycle_id' => [
                'required',
                'integer',
                Rule::exists('booking_cycles', 'id')->where(fn ($query) => $query->where('service_type', 'hostel')->where('status', 'open')),
            ],
            'preference' => ['nullable', 'string', 'max:100'],
            'semester_year' => ['nullable', 'string', 'max:40'],
            'bed_type' => ['nullable', 'string', 'max:50'],
            'room_type' => ['nullable', 'string', 'max:50'],
            'hostel_id' => ['nullable', 'integer', 'exists:hostels,id'],
            'food_diet' => ['nullable', 'string', 'max:50'],
            'mess_type' => ['nullable', 'string', 'max:80'],
        ];
    }
}
