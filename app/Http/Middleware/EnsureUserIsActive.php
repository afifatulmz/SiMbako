<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            return redirect()->route('pending-approval');
        }

        if ($user->role !== 'admin_operator' && ! $user->warehouse_id) {
            return redirect()->route('pending-approval');
        }

        return $next($request);
    }
}
