<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Admin\Entities\User;
use Symfony\Component\HttpFoundation\Response;

class FilledColumnsDataToRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->auth && in_array($request->method(), ['POST'])) {
            $this->addedBy($request);
        }

        return $next($request);
    }

    private function addedBy($request)
    {
        return $request->merge([
            'added_by' => $request->auth->id
        ]);
    }
}
