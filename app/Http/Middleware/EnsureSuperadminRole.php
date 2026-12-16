<?php

namespace App\Http\Middleware;

use App\Support\ApiAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperadminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = ApiAccess::user($request);

        if ($user && ! ApiAccess::isActive($user)) {
            return ApiAccess::forbidden('Account is deactivated.');
        }

        if (! ApiAccess::isSuperadmin($user)) {
            return ApiAccess::forbidden('Unauthorized. Superadmin access required.');
        }

        return $next($request);
    }
}
