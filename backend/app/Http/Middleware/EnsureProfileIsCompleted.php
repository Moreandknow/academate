<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileIsCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasCompletedProfile()) {
            return response()->json([
                'message' => 'Lengkapi NIM dan program studi Anda terlebih dahulu sebelum mengakses fitur ini.',
                'code' => 'PROFILE_INCOMPLETE',
            ], 403);
        }

        return $next($request);
    }
}
