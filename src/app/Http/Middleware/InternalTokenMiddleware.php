<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class InternalTokenMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('X-Internal-Token');

        if ($token !== config('app.internal_token')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
