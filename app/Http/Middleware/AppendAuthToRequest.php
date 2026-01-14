<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\UnauthorizedException;
use Illuminate\Validation\ValidationException;
use Modules\Admin\Entities\User;
use PHPUnit\Event\Code\Throwable;

class AppendAuthToRequest
{
    public function handle(Request $request, Closure $next)
    {
        $user  = Auth::guard('api')->user();

        $client = [
            'ip'    => $request->ip(),
            'agent' => $request->userAgent(),
        ];

        $request->merge([
            'auth'         => $user,
            'client'       => $client
        ]);

        return $next($request);
    }
}
