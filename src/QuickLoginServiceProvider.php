<?php

namespace Scrapkit\QuickLogin;

use Inertia\Inertia;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class QuickLoginServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-quick-login')
            ->hasConfigFile()
            ->hasRoute('quick-login');
    }

    public function packageBooted(): void
    {
        if ($this->app->runningInConsole()) {
            $hook = [
                $this->package->basePath('/../resources/stubs/use-quick-login.ts') => resource_path('js/hooks/use-quick-login.ts'),
            ];

            $this->publishes([
                $this->package->basePath('/../resources/stubs/quick-login.tsx') => resource_path('js/components/quick-login.tsx'),
                ...$hook,
            ], 'quick-login-components');

            // On its own tag, so that forcing it leaves the app's markup alone.
            $this->publishes($hook, 'quick-login-hook');
        }

        // Once every provider has booted, as any of them may set the default.
        $this->app->booted(fn () => LoginTarget::rememberDefaultGuard());

        if (! QuickLogin::enabled() || ! class_exists(Inertia::class)) {
            return;
        }

        Inertia::share('quickLogin', fn (): array => [
            'roles' => QuickLogin::roles(),
        ]);
    }
}
