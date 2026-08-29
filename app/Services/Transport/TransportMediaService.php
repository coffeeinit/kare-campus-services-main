<?php

declare(strict_types=1);

namespace App\Services\Transport;

use App\Models\StudentProfile;
use App\Models\TransportMedia;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class TransportMediaService
{
    public function storeStudentPhoto(User $user, StudentProfile $student, UploadedFile $file): TransportMedia
    {
        if (! in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) throw new RuntimeException('Only JPEG, PNG, and WebP student photos are accepted.');
        if ($file->getSize() > 5 * 1024 * 1024) throw new RuntimeException('The student photo must not exceed 5 MB.');
        $path = $file->store('transport/students/'.$student->id, 'public');
        return TransportMedia::create(['student_id' => $student->id, 'media_type' => 'student_photo', 'path' => $path, 'mime_type' => (string) $file->getMimeType(), 'size_bytes' => (int) $file->getSize(), 'uploaded_by' => $user->id]);
    }

    public function delete(TransportMedia $media): void
    {
        Storage::disk('public')->delete($media->path);
        $media->delete();
    }
}
