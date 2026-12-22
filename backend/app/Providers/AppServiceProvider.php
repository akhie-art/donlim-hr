<?php

namespace App\Providers;

use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            $request = request();
            if ($request && $request->getHost() !== '') {
                $scheme = $request->header('X-Forwarded-Proto') === 'https' || $request->isSecure()
                    ? 'https'
                    : $request->getScheme();

                if ($scheme === 'https') {
                    URL::forceScheme('https');
                }

                $publicHost = trim((string) $request->header('X-Public-Host', ''));
                $isLocalLanHost = $publicHost !== ''
                    && (filter_var($publicHost, FILTER_VALIDATE_IP) !== false
                        || str_ends_with($publicHost, '.local')
                        || $publicHost === 'localhost');

                if ($isLocalLanHost) {
                    $port = $request->getPort();
                    $rootUrl = $scheme . '://' . $publicHost . ($port && ! in_array($port, [80, 443], true) ? ":{$port}" : '');
                } else {
                    $rootUrl = $scheme . '://' . $request->getHttpHost();
                }

                URL::forceRootUrl($rootUrl);
                if (config('filesystems.disks.public.driver') === 'local') {
                    config([
                        'app.url' => $rootUrl,
                        'filesystems.disks.public.url' => rtrim($rootUrl, '/') . '/storage',
                    ]);
                }
            }
        }

        // Berikan akses mutlak tanpa syarat untuk Super Admin
        Gate::before(function ($user, $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'super_admin']) ? true : null;
        });

        LanguageSwitch::configureUsing(function (LanguageSwitch $switch) {
            $switch
                ->locales(['id', 'zh_CN'])
                ->labels([
                    'id' => 'Indonesia',
                    'zh_CN' => '中文 (Mandarin)',
                ])
                ->renderHook(PanelsRenderHook::USER_MENU_BEFORE);
        });

        Event::listen(Login::class, function (Login $event): void {
            $this->logAuthEvent($event->user, 'login', $event->guard);
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user) {
                $this->logAuthEvent($event->user, 'logout', $event->guard);
            }
        });
    }

    private function logAuthEvent(mixed $user, string $eventName, string $guard): void
    {
        try {
            if (! $user instanceof Model) {
                return;
            }

            $label = $user->name ?? $user->email ?? ('User #'.$user->getKey());

            activity('Auth')
                ->causedBy($user)
                ->performedOn($user)
                ->event($eventName)
                ->withProperties([
                    'guard' => $guard,
                    'ip' => request()?->ip(),
                ])
                ->log("{$label} {$eventName} ({$guard})");
        } catch (\Throwable) {
            // Abaikan bila tabel activity_log belum dimigrasikan saat setup awal
        }
    }
}
