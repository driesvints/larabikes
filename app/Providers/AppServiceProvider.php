<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        ResetPassword::createUrlUsing(fn (User $user, string $token): string => rtrim(config('app.url'), '/').route('password.reset', [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ], false));

        Passport::authorizationView('oauth.authorize');
        Passport::tokensCan([
            'read' => 'View bikes and public rider profiles.',
            'write' => 'Create, edit and delete your bikes.',
            'mcp:use' => 'Browse bikes and profiles through MCP.',
            'mcp:write' => 'Edit your public profile and create, edit or delete your bikes and photos through MCP.',
        ]);
        Passport::defaultScopes(['read', 'mcp:use']);
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));

        RateLimiter::for('two-factor', fn (Request $request): Limit => Limit::perMinute(5)
            ->by($request->session()->get('challenge.id') ?? $request->ip()));
        RateLimiter::for('mcp', fn (Request $request): Limit => in_array($request->json('params.name'), ['save_bike', 'delete_bike', 'update_profile'], true)
            ? Limit::perMinute(12)->by('write:'.$request->user()->id)
            : Limit::perMinute(60)->by('read:'.$request->user()->id));

        View::composer('developers', function (BladeView $view): void {
            $connections = request()->user()?->tokens()
                ->whereNull('name')
                ->where('revoked', false)
                ->with('client')
                ->latest()
                ->get()
                ->groupBy('client_id');

            $view->with('connections', $connections);
        });
    }
}
