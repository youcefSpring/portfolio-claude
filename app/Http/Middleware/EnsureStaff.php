<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaff
{
    /**
     * Only admins, teachers and editors may use the admin area.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && ($user->isAdmin() || $user->isTeacher() || $user->isEditor()), 403);

        return $next($request);
    }
}
