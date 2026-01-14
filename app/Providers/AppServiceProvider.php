<?php

namespace App\Providers;

use App\Enums\TokenAbility;
use App\Enums\UserRoleEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

use Modules\Booking\Services\GoogleCalendarService;
use Modules\General\Services\CouponService;
use Modules\General\Services\PaymentService;
use Modules\General\Services\Notifications\TwilioSmsService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->bindModules();
        $this->bootTwillioSmsServiceConfig();
        $this->bootPaymentServiceConfig();
        $this->bootCouponServiceConfig();
        // $this->bootGoogleCalendarServiceConfig();
        // $this->bindTimezoneService();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Model::preventLazyLoading(!app()->isProduction());

        if (env('APP_ENV') !== 'local') {
            URL::forceScheme('https');
        }

        Str::macro('join', function (array $items, string $glue = '-') {
            // Filter out null or empty values
            $filtered = array_filter($items, fn($item) => !is_null($item) && $item !== '');

            return implode($glue, $filtered);
        });

        Str::macro('suffix', function ($value, $suffix) {
            return $value . '-' . $suffix;
        });

        Str::macro('prefix', function ($value, $prefix) {
            return $prefix . '-' . $value;
        });

        Gate::after(function ($user, $ability) {
            return $user->hasRole(UserRoleEnum::SUPERADMIN->value); // note this returns boolean
        });

        // Sanctum::usePersonalAccessTokenModel(
        //     \App\Sanctum\CustomSanctumToken::class
        // );

        $this->overrideSanctumConfigurationToSupportRefreshToken();
    }

    private function overrideSanctumConfigurationToSupportRefreshToken(): void
    {
        Sanctum::$accessTokenAuthenticationCallback = function ($accessToken, $isValid) {
            $abilities = collect($accessToken->abilities);
            if (!empty($abilities) && $abilities[0] === TokenAbility::ISSUE_ACCESS_TOKEN->value) {
                return $accessToken->expires_at && $accessToken->expires_at->isFuture();
            }

            return $isValid;
        };

        Sanctum::$accessTokenRetrievalCallback = function ($request) {
            if (!$request->routeIs('refresh')) {
                return str_replace('Bearer ', '', $request->headers->get('Authorization'));
            }

            return $request->cookie('refreshToken') ?? '';
        };
    }

    // protected function bindTimezoneService()
    // {
    //     $this->app->singleton(TimezoneService::class, function ($app) {
    //         return new TimezoneService(new CountryRepository());
    //     });
    // }

    protected function bootTwillioSmsServiceConfig()
    {
        $this->app->singleton(TwilioSmsService::class, function ($app) {
            return new TwilioSmsService();
        });
    }

    protected function bootCouponServiceConfig()
    {
        $this->app->singleton(CouponService::class);
    }


    protected function bootPaymentServiceConfig()
    {
        $this->app->singleton(PaymentService::class, function ($app) {
            return new PaymentService('stripe', config('services.stripe'));
        });
    }

    // protected function bootGoogleCalendarServiceConfig()
    // {
    //     $this->app->singleton(GoogleCalendarService::class, function ($app) {
    //         return new GoogleCalendarService();
    //     });
    // }

    protected function bindModules()
    {
        $modulesPath = base_path('Modules');
        $modules = File::directories($modulesPath);

        foreach ($modules as $module) {
            $moduleName = basename($module);
            $this->bindServiceRepositoryInterface($moduleName);
        }
    }

    private function bindServiceRepositoryInterface($moduleName)
    {
        $interfacesPath = base_path("Modules/{$moduleName}/Interfaces");

        if (File::exists($interfacesPath)) {
            $interfaces = File::files($interfacesPath);

            foreach ($interfaces as $interface) {
                $interfaceName = $interface->getFilenameWithoutExtension();
                $className = Str::replaceLast('Interface', '', $interfaceName);

                $repositoryClass = "Modules\\{$moduleName}\\Repositories\\{$className}";
                $serviceClass = "Modules\\{$moduleName}\\Services\\{$className}Service";
                $interfaceFullName = "Modules\\{$moduleName}\\Interfaces\\{$interfaceName}";

                if (class_exists($repositoryClass) && interface_exists($interfaceFullName)) {
                    $this->app->bind($interfaceFullName, $repositoryClass);
                }

                if (class_exists($serviceClass) && interface_exists($interfaceFullName)) {
                    $this->app->bind($interfaceFullName, function ($app) use ($serviceClass, $interfaceFullName) {
                        return new $serviceClass($app->make($interfaceFullName));
                    });
                }
            }
        }
    }
}
