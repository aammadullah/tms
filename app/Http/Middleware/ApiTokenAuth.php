<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $header = $request->header('Authorization');
        if (!$header || !preg_match('/^Bearer\s+(\S+)/', $header, $m)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        $token = $m[1];
        foreach (config('translation.api_tokens', []) as $valid) {
            if (hash_equals($valid, $token)) {
                return $next($request);
            }
        }
        return response()->json(['message' => 'Unauthorized'], 401);
    }
}
