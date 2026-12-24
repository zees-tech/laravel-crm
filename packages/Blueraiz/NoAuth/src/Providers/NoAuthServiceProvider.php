<?php

namespace Blueraiz\NoAuth\Providers;

use Blueraiz\Core\ViewRenderEventManager;
use Blueraiz\NoAuth\Http\Middleware\NoAuthLoginFlow;
use Blueraiz\NoAuth\Services\NoAuthClient;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class NoAuthServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(Router $router): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/routes.php');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'noauth');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'noauth');

        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $router->pushMiddlewareToGroup('web', NoAuthLoginFlow::class);

        Event::listen('admin.sessions.login.form_controls.after', function (ViewRenderEventManager $viewRenderEventManager) {
            if ($this->app->make(NoAuthClient::class)->isConfigured()) {
                $viewRenderEventManager->addTemplate('noauth::login-button');
            }
        });

        $this->app->register(ModuleServiceProvider::class);
    }

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/noauth.php', 'noauth');
    }
}
