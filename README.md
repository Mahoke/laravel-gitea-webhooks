# Gitea webhooks for Laravel

Receive signed Gitea webhooks and dispatch typed Laravel events using Spatie Webhook Client. Requires PHP 8.3+ and Laravel 13.

## Installation

~~~sh
composer require mahoke/laravel-gitea-webhooks
php artisan migrate
~~~

Set `GITEA_WEBHOOK_SECRET` in your application's environment. In Gitea, add a **Gitea** webhook with the same secret, set the target URL to `https://your-app.example/webhooks/gitea/default`, and select **POST** and **application/json**. If your application uses an asynchronous queue, run a queue worker.

## Usage

Register a listener in the `boot()` method of your application's service provider.

~~~php
namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Mahoke\GiteaWebhooks\Events\PushReceived;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(PushReceived::class, function (PushReceived $event): void {
            logger()->info('Gitea push', ['ref' => $event->payload()->ref()]);
        });
    }
}
~~~

`payload()` returns the event-specific payload object. Use `rawPayload()` for the decoded array or `$event->delivery->signed_body` for the original signed JSON.

[Configuration and replay](docs/configuration.md) · [Supported events](docs/webhook-event-coverage.md) · [MIT license](LICENSE)
