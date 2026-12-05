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

        if (!ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden('Unauthorized. Staff access required.');
        }

        return $next($request);
    }
}
