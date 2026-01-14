<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ConvertQueryToFilters
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->has('filters')) {
            return $next($request);
        }

        $filters = [];
        $index = 0;

        // Get raw query string (preserves dots exactly as sent)
        $rawQuery = $request->getQueryString() ?? '';

        if ($rawQuery !== '') {
            // split pairs without using parse_str (parse_str will convert dots -> underscores)
            $pairs = explode('&', $rawQuery);

            foreach ($pairs as $pair) {
                if ($pair === '') {
                    continue;
                }

                // split into key=value (only at first =)
                $parts = explode('=', $pair, 2);
                $rawKey = urldecode($parts[0]);
                $rawValue = isset($parts[1]) ? urldecode($parts[1]) : '';

                // skip existing filters param (if someone sent filters[...] directly)
                if (str_starts_with($rawKey, 'filters')) {
                    continue;
                }

                // skip empty keys
                if ($rawKey === '') {
                    continue;
                }

                // handle comma-separated multi-values: status=1,0 => two filters
                if (is_string($rawValue) && strpos($rawValue, ',') !== false) {
                    foreach (explode(',', $rawValue) as $val) {
                        $filters[$index][$rawKey] = $val;
                        $index++;
                    }
                } else {
                    $filters[$index][$rawKey] = $rawValue;
                    $index++;
                }
            }
        } else {
            // Fallback: if no raw query (unlikely), use normal $request->query() but be aware of dot->underscore.
            foreach ($request->query() as $k => $v) {
                if ($k === 'filters') continue;
                if (is_string($v) && strpos($v, ',') !== false) {
                    foreach (explode(',', $v) as $val) {
                        $filters[$index][$k] = $val;
                        $index++;
                    }
                } else {
                    $filters[$index][$k] = $v;
                    $index++;
                }
            }
        }

        $request->merge([
            'filters' => $filters
        ]);

        // dd($request->all());

        // Optionally remove 'filters' from request->query/request->request to avoid duplicates:
        // $request->query->remove('filters');
        // $request->request->remove('filters');

        return $next($request);
    }
}
