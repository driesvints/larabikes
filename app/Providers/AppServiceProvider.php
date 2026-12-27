<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passport::$deviceCodeGrantEnabled = false;
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::authorizationView('oauth.authorize');
        Passport::tokensCan([
            'read' => 'View bikes and public rider profiles.',
            'write' => 'Create, edit and delete your bikes.',
            'mcp:use' => 'Connect to the read-only Larabikes MCP server.',
        ]);
        Passport::defaultScopes(['read', 'mcp:use']);
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));

        View::composer('developers', function (BladeView $view): void {
            $connections = request()->user()?->tokens()
                ->where('revoked', false)
                ->with('client')
                ->latest()
                ->get()
                ->groupBy('client_id');

            $view->with('connections', $connections);
        });
    }
}
