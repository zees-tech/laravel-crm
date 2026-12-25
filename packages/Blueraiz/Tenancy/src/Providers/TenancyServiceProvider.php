<?php

namespace Blueraiz\Tenancy\Providers;

use Blueraiz\Tenancy\Console\Commands\CreateOwnerOrg;
use Blueraiz\Tenancy\Http\Middleware\ResolveOwnerOrg;
use Blueraiz\Tenancy\Listeners\NoAuthOrganizationEvents;
use Blueraiz\Tenancy\Listeners\NoAuthSignIn;
use Blueraiz\Tenancy\Models\OwnerOrgProxy;
use Blueraiz\Tenancy\Scopes\OwnerOrgScope;
use Blueraiz\Tenancy\Services\OwnerOrgContext;
use Blueraiz\User\Models\UserProxy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->registerMiddleware($router);

        Event::listen('noauth.login.verifying', [NoAuthSignIn::class, 'verifying']);

        Event::listen('noauth.login.before', [NoAuthSignIn::class, 'signingIn']);

        Event::listen('integrati.event', [NoAuthOrganizationEvents::class, 'handle']);

        if ($this->app->runningInConsole()) {
            $this->commands([CreateOwnerOrg::class]);
        }

        $this->app->register(ModuleServiceProvider::class);

        /**
         * Once every module has registered its models.
         */
        $this->app->booted(function () {
            $this->registerUserMembership();

            foreach (config('tenancy.models', []) as $modelClass) {
                OwnerOrgScope::applyTo($modelClass);
            }
        });
    }

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/tenancy.php', 'tenancy');

        $this->app->scoped(OwnerOrgContext::class);
    }

    /**
     * In the web group, after the session and the signed-in user are known and before route
     * model binding, so models bound from the URL are looked up for the organization.
     *
     * On the router, as the NoAuth package does: going through the HTTP kernel would set the
     * router's middleware groups again, dropping what other packages added to them.
     */
    protected function registerMiddleware(Router $router): void
    {
        $router->pushMiddlewareToGroup('web', ResolveOwnerOrg::class);

        $priority = $router->middlewarePriority;

        $index = array_search(SubstituteBindings::class, $priority, true);

        if ($index !== false && ! in_array(ResolveOwnerOrg::class, $priority, true)) {
            array_splice($priority, $index, 0, [ResolveOwnerOrg::class]);

            $router->middlewarePriority = $priority;
        }
    }

    /**
     * A user's organizations, without changing the User package: `$user->ownerOrgs`. A new
     * user joins the organization they are created in, or, when none is current (the
     * installer, a console command), the only one there is.
     */
    protected function registerUserMembership(): void
    {
        $userClass = UserProxy::modelClass();

        $userClass::resolveRelationUsing(
            'ownerOrgs',
            fn (Model $user) => $user->belongsToMany(OwnerOrgProxy::modelClass(), 'owner_org_users')->withTimestamps()
        );

        $userClass::created(function (Model $user) {
            $ownerOrgClass = OwnerOrgProxy::modelClass();

            $ownerOrg = $this->app->make(OwnerOrgContext::class)->get()
                ?? ($ownerOrgClass::query()->count() === 1 ? $ownerOrgClass::query()->first() : null);

            $ownerOrg?->users()->syncWithoutDetaching([$user->getKey()]);
        });
    }
}
