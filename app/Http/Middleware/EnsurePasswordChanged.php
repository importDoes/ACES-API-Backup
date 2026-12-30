<?php

namespace App\Http\Middleware;

use App\Support\ApiAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = ApiAccess::user($request);

        if ($user && $user->password_changed_at) {
            try {
                $payload = auth('api')->payload();
                $iat = $payload?->get('iat');
                if ($iat !== null && (int) $iat < $user->password_changed_at->timestamp) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Session expired due to password change. Please log in again.',
                    ], 401);
                }
            } catch (\Throwable $e) {
                // No raw JWT payload (e.g. actingAs in tests without a signed JWT)
            }
        }

        if ($user && $user->must_change_password === true) {
            return ApiAccess::forbidden('Password change required before accessing this resource.');
        }

        return $next($request);
    }
}
