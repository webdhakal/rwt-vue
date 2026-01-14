<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Admin\Entities\User;
use Symfony\Component\HttpFoundation\Response;

class CheckCompany
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // $companyId = $request->header('X-COMPANY-ID');

        // if (!User::whereEmail($request->email)->whereHas('companies', function ($query) use ($companyId) {
        //     $query->where('uuid', $companyId);
        // })->exists()) {
        //     return response()->json([
        //         'message' => 'You are not permitted to login for this company.',
        //     ], Response::HTTP_FORBIDDEN);
        // }

        // dd(22);
        return $next($request);
    }
}
