<?php

namespace App\Http\Middleware;

use App\Support\ApiAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = ApiAccess::user($request);

        if ($user && ! ApiAccess::isActive($user)) {
            return ApiAccess::forbidden('Account is deactivated.');
        }

        if (! ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden('Unauthorized. Staff access required.');
        }

        return $next($request);
    }
}
