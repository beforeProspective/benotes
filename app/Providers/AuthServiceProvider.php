<?php

namespace App\Providers;

use App\Models\PublicShare;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        $this->app['auth']->viaRequest('api', function ($request) {
            return app('auth')->setRequest($request)->user();
        });

        $this->app['auth']->viaRequest('token', function ($request) {
            if ($request->bearerToken()) {
                $token = $request->bearerToken();

                // Try to authenticate via the share token first
                $share = PublicShare::where('token', $token)
                    ->where('is_active', true)
                    ->first();

                if ($share) {
                    return $share;
                }

                // Fall back to verified_token (password was already provided)
                $share = PublicShare::where('verified_token', $token)
                    ->where('is_active', true)
                    ->first();

                if ($share) {
                    $share->password_verified = true;
                    return $share;
                }
            }
        });
    }
}
