<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ExportRoutesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'route:export {type=all}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export routes to a markdown file with proper table and colors (options: all, web, api, namespace)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->argument('type');
        $filePath = base_path("routes_{$type}.md");

        // Get all routes
        $routes = collect(Route::getRoutes())->map(function ($route) {
            return [
                'Method'     => $this->combineMethods($route->methods()),
                'URI'        => $route->uri() ?: '-',
                'Name'       => $route->getName() ?? '-',
                'Action'     => Str::after($route->getActionName(), 'Controllers\\') ?: '-',
                'Middleware' => collect($route->middleware())
                    ->reject(fn($m) => Str::startsWith($m, ['role:', 'permission:']))
                    ->implode(',') ?: '-',
                'Roles/Permissions' => $this->formatRolesPermissions($route->middleware()),
            ];
        });

        // Filter routes based on type
        if ($type === 'web' || $type === 'api') {
            $routes = $routes->filter(fn($route) => str_contains($route['Middleware'], $type));
        } elseif ($type !== 'all') {
            $routes = $routes->filter(fn($route) => str_contains($route['Action'], "Modules\\$type"));
        }

        // Format table as Markdown
        $headers = ['Method', 'URI', 'Name', 'Action', 'Middleware', 'Roles/Permissions'];
        $table = $this->formatTableToMarkdown($headers, $routes);

        // Save to file
        File::put($filePath, $table);
        $this->info("Routes exported successfully to: {$filePath}");
    }

    /**
     * Combine methods into a single string separated by pipe symbols.
     */
    private function combineMethods(array $methods)
    {
        $allowedMethods = array_filter($methods, fn($method) => !in_array($method, ['HEAD', 'PATCH']));

        // If there are multiple methods, join them with a pipe symbol.
        return implode('|', $allowedMethods);
    }

    protected function formatRolesPermissions(array $middleware): string
    {
        $roles = collect($middleware)
            ->filter(fn($m) => Str::startsWith($m, 'role:'))
            ->map(fn($m) => Str::after($m, 'role:'))
            ->implode(', ');

        $permissions = collect($middleware)
            ->filter(fn($m) => Str::startsWith($m, 'permission:'))
            ->map(fn($m) => Str::after($m, 'permission:'))
            ->implode(', ');

        $formatted = collect([
            $roles ? "<span style='color: orange;'>Role(s): $roles</span>" : null,
            $permissions ? "<span style='color: violet;'>Permission(s): $permissions</span>" : null,
        ])->filter()->implode(' | ');

        // Wrap in a nowrap span
        return "<span style='white-space: nowrap;'>$formatted</span>" ?: '-';
    }

    /**
     * Format the data as a Markdown table.
     */
    private function formatTableToMarkdown(array $headers, $rows)
    {
        // Add colored headers using HTML-style formatting
        $coloredHeaders = array_map(fn($header) => $this->colorText($header, 'green'), $headers);

        // Markdown header
        $markdownTable = "| " . implode(" | ", $coloredHeaders) . " |\n";
        $markdownTable .= "| " . implode(" | ", array_fill(0, count($headers), '---')) . " |\n";

        // Add rows
        foreach ($rows as $row) {
            // Replace any empty value with a hyphen '-'
            $row = array_map(fn($value) => $value ?: '-', $row);
            $markdownTable .= "| " . implode(" | ", $row) . " |\n";
        }

        return $markdownTable;
    }

    /**
     * Color the text based on the type.
     */
    private function colorText($text, $color)
    {
        switch ($color) {
            case 'cyan':
                return "<span style='color: cyan'>{$text}</span>";  // Cyan color in HTML
            case 'green':
                return "<span style='color: green'>{$text}</span>";  // Green color in HTML
            case 'yellow':
                return "<span style='color: yellow'>{$text}</span>";  // Yellow color in HTML
            default:
                return $text;
        }
    }
}
