<?php

use App\Http\Middleware\AcceptJson;
use App\Http\Middleware\ApiHeaders;
use App\Http\Middleware\AppendAuthToRequest;
use App\Http\Middleware\AppendMorphsToRequest;
use App\Http\Middleware\CheckCompany;
use App\Http\Middleware\FilledColumnsDataToRequest;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);
        // $middleware->statefulApi();

        $middleware->append([
            // \App\Http\Middleware\CheckAdmin::class,
            \App\Http\Middleware\CastStringInputsToArray::class,
        ]);

        $middleware->alias([
            'role'               => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'         => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,

            // 'abilities'  => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            // 'ability'    => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,

            // 'guard' => \App\Http\Middleware\SetGuard::class,
            'verified'   => \App\Http\Middleware\EnsureEmailIsVerified::class,
            'active'     => \App\Http\Middleware\CheckUserActive::class
        ]);

        $middleware->api(append: [
            // AcceptJson::class,
            AppendAuthToRequest::class,
            FilledColumnsDataToRequest::class,
            CheckCompany::class,
            AppendMorphsToRequest::class
        ]);

        $middleware->web(append: [
            AppendAuthToRequest::class,
            FilledColumnsDataToRequest::class,
            CheckCompany::class,
            AppendMorphsToRequest::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            \App\Http\Middleware\ConvertQueryToFilters::class,
        ]);
    })
    ->withBroadcasting(
        __DIR__ . '/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['api', 'auth:api']],
    )
    ->withExceptions(function (Exceptions $exceptions) {
        // handleExceptions($exceptions);
    })->create();


function handleExceptions($exceptions)
{
    /**
     * ✅ Validation Exception (422)
     */
    $exceptions->render(function (ValidationException $e, Request $request) {
        $errors = $e->errors();
        $first  = collect($errors)->flatten()->first();

        if ($request->expectsJson()) {
            return response()->json([
                'status'      => 'error',
                'status_code' => 422,
                'method'      => $request->method(),
                'message'     => $first ?? 'Validation failed',
                'payload'     => $errors,
            ], 422);
        }

        session()->flash('error', $e->getMessage());

        return redirect()->back()
            ->withErrors($errors)
            ->withInput();
    });

    /**
     * ✅ Authentication Exception (401)
     */
    $exceptions->render(function (AuthenticationException $e, Request $request) {
        if ($request->expectsJson()) {
            return response()->json([
                'status'      => 'error',
                'status_code' => 401,
                'method'      => $request->method(),
                'message'     => 'Unauthenticated',
            ], 401);
        }

        return redirect()->route('login');
    });

    /**
     * ✅ Authorization Exception (403)
     */
    $exceptions->render(function (AuthorizationException $e, Request $request) {
        if ($request->expectsJson()) {
            return response()->json([
                'status'      => 'error',
                'status_code' => 403,
                'method'      => $request->method(),
                'message'     => $e->getMessage() ?: 'Forbidden',
            ], 403);
        }

        session()->flash('error', $e->getMessage());

        abort(403);
    });

    /**
     * ✅ Model Not Found (404)
     */
    $exceptions->render(function (ModelNotFoundException $e, Request $request) {
        if ($request->expectsJson()) {
            return response()->json([
                'status'      => 'error',
                'status_code' => 404,
                'method'      => $request->method(),
                'message'     => 'Resource not found',
            ], 404);
        }

        session()->flash('error', $e->getMessage());
        abort(404);
    });

    /**
     * ✅ Spatie Role / Permission Exceptions (422)
     */
    $exceptions->render(function (
        RoleDoesNotExist|PermissionDoesNotExist $e,
        Request $request
    ) {
        if ($request->expectsJson()) {
            return response()->json([
                'status'      => 'error',
                'status_code' => 422,
                'method'      => $request->method(),
                'message'     => $e->getMessage(),
            ], 422);
        }

        session()->flash('error', $e->getMessage());
        return redirect()->back()->with('error', $e->getMessage());
    });

    /**
     * ✅ HTTP Exceptions (403, 404, etc.)
     */
    $exceptions->render(function (HttpException $e, Request $request) {
        if ($request->expectsJson()) {
            return response()->json([
                'status'      => 'error',
                'status_code' => $e->getStatusCode(),
                'method'      => $request->method(),
                'message'     => $e->getMessage() ?: 'HTTP Error',
            ], $e->getStatusCode());
        }

        session()->flash('error', $e->getMessage());
        abort($e->getStatusCode());
    });

    /**
     * ✅ Fallback (500)
     */
    $exceptions->render(function (Throwable $e, Request $request) {
        if ($request->expectsJson()) {
            return response()->json([
                'status'      => 'error',
                'status_code' => 500,
                'method'      => $request->method(),
                'message'     => config('app.debug')
                    ? $e->getMessage()
                    : 'Internal server error',
            ], 500);
        }

        session()->flash('error', $e->getMessage());
        throw $e;
    });
}
