<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class GiteaWebhookServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/gitea-webhooks.php', 'gitea-webhooks');
    }

    public function boot(Router $router): void
    {
        $this->publishes([__DIR__.'/../config/gitea-webhooks.php' => config_path('gitea-webhooks.php')], 'gitea-webhooks-config');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $methods = config('gitea-webhooks.allow_get') ? ['GET', 'POST'] : ['POST'];
        $path = config()->string('gitea-webhooks.path');

        $router->match($methods, $path.'/{endpoint}', ReceiveGiteaWebhook::class)
            ->where('endpoint', '[a-zA-Z0-9_-]{1,64}')
            ->name('gitea-webhooks.receive');

        $this->commands([ReplayGiteaWebhook::class]);
    }
}
