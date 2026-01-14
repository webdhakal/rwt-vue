<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CastStringInputsToArray
{
    public function handle(Request $request, Closure $next)
    {
        $input = $request->all();

        foreach ($input as $key => $value) {
            if (is_string($value)) {
                // If it's a JSON string like '["a","b"]'
                if ($this->isJsonArray($value)) {
                    $input[$key] = json_decode($value, true);
                }
            }
        }

        $request->merge($input);

        return $next($request);
    }

    protected function isJsonArray($value): bool
    {
        if (!is_string($value)) return false;

        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE && is_array($decoded);
    }
}
