<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIdentityRoleBoundary
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null) {
            $roles = $user->getRoleNames();
            $hasStudentIdentity = $user->studentIdentity()->where('identity_status', 'active')->exists();
            $hasStaffIdentity = $user->staffIdentity()->where('identity_status', 'active')->exists();
            $hasStaffRole = $roles->contains(static fn (string $role): bool => $role !== 'student');
            if ($hasStudentIdentity && ($hasStaffRole || $roles->contains('student') === false)) abort(403, 'Student accounts may only use the common student role.');
            if ($hasStaffIdentity && $roles->contains('student')) abort(403, 'Staff accounts may not use the common student role.');
            if ($hasStudentIdentity && $hasStaffIdentity) abort(403, 'An account cannot be both student and staff.');
        }
        return $next($request);
    }
}
