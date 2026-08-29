<?php

declare(strict_types=1);

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use App\Services\Transport\TransportMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransportMediaController extends Controller
{
    public function uploadStudentPhoto(Request $request, TransportMediaService $media): RedirectResponse
    {
        $student = StudentProfile::query()->where('person_id', $request->user()->person_id)->firstOrFail();
        $data = $request->validate(['photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $media->storeStudentPhoto($request->user(), $student, $data['photo']);
        return back()->with('status', 'Transport student photo uploaded.');
    }
}
