<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVerifiedFreelancer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Authentication is required.',
            ], 401);
        }

        if (! $user->isFreelancer() || ! $user->is_verified) {
            return response()->json([
                'message' => 'Only verified freelancers can perform this action.',
            ], 403);
        }

        return $next($request);
    }
}
