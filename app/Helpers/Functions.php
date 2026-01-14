<?php

use App\Mail\PasswordResetMail;
use App\Mail\ResetPasswordMail;
use App\Mail\SetPasswordMail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Enum;
use Modules\Booking\Entities\Appointment;
use Modules\Ecommerce\Entities\Product;
use Modules\General\Entities\CurrencyRate;
use Modules\General\Entities\PaymentGateway;
use Modules\General\Entities\SiteSetting;
use Modules\General\Entities\StaticOption;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

function get_static_option($key, $default = null)
{
    $option_name = $key;
    // $value = \Illuminate\Support\Facades\Cache::remember($option_name, 3600, function () use ($option_name) {
    try {
        $staticOption = StaticOption::where('option_name', $option_name)->first();
        if ($staticOption && !$staticOption->option_setting) {
            return $staticOption->option_value;
        }

        return $staticOption->option_setting;
    } catch (\Exception $e) {
        return $default;
    }
    // });

    return !empty($value) ? $value->option_value : $default;
}

function translations($file)
{
    if (!file_exists($file)) {
        return [];
    }

    return json_decode(file_get_contents($file), true);
}

function generateSKU($product)
{
    $sku = Str::upper(
        substr(preg_replace('/[^A-Z0-9]/', '', $product->category->name), 0, 3) .
            '-' .
            substr(preg_replace('/[^A-Z0-9]/', '', $product->brand->name), 0, 3) .
            '-' .
            Str::random(6)
    );
    if (Product::where('sku', $sku)->exists()) {
        return generateSKU($product);
    }
    return $sku;
}

// prepare options from enums
function makeEnumOptions($enum)
{
    return collect($enum::cases())
        ->map(fn($status) => [
            'label' => Str::of($status->name)->replace('_', ' ')->title(),
            'value' => $status->value,
        ])
        ->values()
        ->toArray();
}

function humanize_date($date)
{
    return $date ? \Carbon\Carbon::parse($date)->format('d M Y') : null;
}

function humanize_date_time($date)
{
    return $date ? \Carbon\Carbon::parse($date)->format('d M Y H:i A') : null;
}

function humanize_time($time)
{
    return $time ? \Carbon\Carbon::parse($time)->format('H:i') : null;
}

// humanize with AM PM
function humanize_clock($time)
{
    return $time ? \Carbon\Carbon::parse($time)->format('h:i A') : null;
}

function humanize_working_time($time)
{
    return $time ? \Carbon\Carbon::parse($time)->format('G\h i\m') : "0h 0m";
}

function humanize_duration($time)
{
    return $time ? \Carbon\Carbon::parse($time)->format('G\h i\m') : "0h 0m";
}

function getAdminDefaultEmail(): string
{
    return 'admin@gmail.com';
}

function valid_enum($cases)
{
    return implode(',', array_map(fn($case) => $case->value, $cases::cases()));
}

function valid_model($model)
{
    $currentModelClass = getCurrentModelClass(); // returns current models from controller route actions
    // Match current retrieved model with the derived model class
    if (is_string($currentModelClass) && (class_exists($currentModelClass) && (get_class($model) === $currentModelClass) || ("App\Models\Auth" === $currentModelClass))) {
        return true;
    }

    return false;
}

function getTaxFromSiteSetting()
{
    $siteSetting = SiteSetting::where('branch_id', null)->first();
    if (!$siteSetting) {
        return 0.00;
    }

    return $siteSetting->tax_rate ?? 0.00;
}

function getCurrency()
{
    $siteSetting = SiteSetting::where('branch_id', null)->first();
    if (!$siteSetting) {
        return 'LKR';
    }

    return $siteSetting->currency->code ?? 'LKR';
}

function getRandomImage()
{
    return 'https://picsum.photos/400/400?random=' . rand(1, 1000) . '&blur=2';
}

function getAdminEmail()
{
    $siteSetting = SiteSetting::where('branch_id', null)->first();
    $emailData = $siteSetting ? $siteSetting->email : ['primary' => null];
    return $emailData['primary'] ?? getAdminDefaultEmail();
}

function getConversionRate($fromCurrency, $toCurrency): float
{
    if ($fromCurrency === $toCurrency) {
        return 1;
    }

    $currencyRate = CurrencyRate::where('base_currency', $fromCurrency)
        ->where('target_currency', $toCurrency)
        ->first();

    if (!$currencyRate) {
        $inverseRate = CurrencyRate::where('base_currency', $toCurrency)
            ->where('target_currency', $fromCurrency)
            ->first();

        if ($inverseRate && $inverseRate->rate > 0) {
            $currencyRate = new CurrencyRate(['rate' => 1 / $inverseRate->rate]);
        }
    }

    if (!$currencyRate) {
        Log::error('Currency conversion rate not found', [
            'from' => $fromCurrency,
            'to' => $toCurrency,
        ]);
        return 1;
    }

    return $currencyRate->rate;
}

// function add_with_service_time(Appointment $appointment)
// {
//     return Carbon::createFromFormat('Y-m-d H:i:s', $appointment->appointment_date)->addMinutes(Carbon::createFromFormat('H:i:s', $appointment->service->duration)->hour * 60 + Carbon::createFromFormat('H:i:s', $appointment->service->duration)->minute)->format('Y-m-d H:i:s');
// }

function send_password_reset_email($data)
{
    Mail::to($data['email'])->queue(new ResetPasswordMail($data));
}

function send_password_set_email($data)
{
    Mail::to($data['email'])->queue(new SetPasswordMail($data));
}

/**
 * Infer the model class from the route name by taking the last segment before the action.
 *
 * @param string|null $routeName
 * @return string|null
 */
function getModelForRoute($routeName): ?string
{
    if (!$routeName) {
        return null;
    }

    // Split the route name by dots
    $segments = explode('.', $routeName);
    if (count($segments) < 2) {
        return null;
    }

    // Get the segment before the last action (e.g., 'index', 'show')
    $lastSegment = $segments[count($segments) - 2];

    // Convert to model name (e.g., appointments -> Appointment)
    $modelName = ucfirst($lastSegment);

    // Ensure singular form for resource routes (e.g., appointments -> Appointment)
    $modelName = \Illuminate\Support\Str::singular($modelName);

    return getModelClass($modelName);
}

/**
 * Get the model class from the model name.
 *
 * @param string $modelName
 * @return string|null
 */
function getModelClass(string $modelName): ?string
{
    if (!$modelName) {
        return null;
    }

    // $modelName = match ($modelName) {
    //     'variants' => 'ProductVariant',
    //     default => $modelName,
    // };

    $modelName = Str::singular(ucfirst($modelName));

    // Check App\Models first
    $modelClass = '\\App\\Models\\' . $modelName;

    if (class_exists($modelClass)) {
        return $modelClass;
    } else {
        // Check Modules/*/Entities
        $modulesPath = base_path('Modules');
        if (File::isDirectory($modulesPath)) {
            $moduleDirs = File::directories($modulesPath);
            foreach ($moduleDirs as $moduleDir) {
                $moduleName = basename($moduleDir);
                $modelClass = "Modules\\{$moduleName}\\Entities\\{$modelName}";
                if (class_exists($modelClass)) {
                    return $modelClass;
                }
            }
        }
    }

    return null;
}

function getCurrentModelClass(): ?string
{
    $action = request()->route()?->getAction('controller');

    if (!$action || !is_string($action)) {
        return null;
    }

    [$controllerClass] = explode('@', $action);

    // Determine base class without 'Controller' suffix
    $baseClass = Str::beforeLast($controllerClass, 'Controller');

    // Check if it's a module-based controller
    if (Str::startsWith($controllerClass, 'Modules\\')) {
        $modelClass = Str::replaceLast('Http\\Controllers', 'Entities', $baseClass);
    } else {
        $modelClass = Str::replaceLast('Http\\Controllers', 'Models', $baseClass);
    }

    return match ($modelClass) {
        "App\Models\Auth" => Modules\Admin\Entities\User::class,
        default => $modelClass
    };
}

function isUuid($value)
{
    return is_string($value) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value);
}

function allowed_filter_time_periods(): array
{
    return ['today', 'yesterday', 'this_week', 'last_week', 'this_month', 'last_month', 'this_year', 'last_year', 'range'];
}

function getCategory()
{
    $categories = request()->attributes->get('categories');
    if ($categories) {
        return $categories;
    }
    return [];
}

function generateOtp(): int
{
    return config('app.env') === 'local' ? '123456' : str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function currency_format($amount)
{
    return '$' . number_format((float) $amount, 2);
}

function frontUrl(string $path, array $query = []): string
{
    return rtrim(config('app.front_url'), '/') .
        '/' . ltrim($path, '/') .
        ($query ? '?' . http_build_query($query) : '');
}
