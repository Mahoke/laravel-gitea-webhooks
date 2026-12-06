<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Mahoke\GiteaWebhooks\Events\WebhookReceived;
use Mahoke\GiteaWebhooks\GiteaWebhookServiceProvider;
use Spatie\WebhookClient\WebhookClientServiceProvider;
use Symfony\Component\Console\Input\ArgvInput;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$state = getenv('GITEA_WEBHOOK_LIVE_STATE');
if ($state === false || ! is_file($state.'/secret') || ! is_file($state.'/receiver.sqlite')) {
    throw new RuntimeException('Initialize the isolated live receiver first.');
}

$app = Application::configure(dirname(__DIR__, 2))
    ->withProviders([WebhookClientServiceProvider::class, GiteaWebhookServiceProvider::class])
    ->withRouting(using: static function (): void {})
    ->withExceptions()
    ->create();

$app->afterBootstrapping(
    LoadConfiguration::class,
    static function (Application $app) use ($state): void {
        $secret = trim(file_get_contents($state.'/secret'));
        $app['config']->set([
            'gitea-webhooks.endpoints' => array_fill_keys(['default', 'form', 'get'], ['signing_secret' => $secret]),
            'gitea-webhooks.allow_get' => true,
            'database.default' => 'sqlite',
            'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => $state.'/receiver.sqlite'],
            'queue.default' => 'sync',
            'logging.default' => 'errorlog',
        ]);
    },
);

$app->booted(static function (): void {
    Event::listen('Mahoke\\GiteaWebhooks\\Events\\*', static function (string $class, array $args): void {
        $event = $args[0];
        if (! $event instanceof WebhookReceived) {
            throw new RuntimeException('Unexpected event.');
        }

        $wire = json_decode($event->delivery->signed_body, true, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        if ($event->payload() !== $wire) {
            throw new RuntimeException('Event payload differs from the signed delivery.');
        }

        $event->delivery->getConnection()->table('live_dispatches')->insert([
            'delivery_id' => $event->delivery->delivery_id,
            'event_class' => $class,
        ]);
    });
});

if (PHP_SAPI === 'cli') {
    $app->booted(static function (): void {
        if (! Schema::hasTable('live_dispatches')) {
            Schema::create('live_dispatches', static function (Blueprint $table): void {
                $table->string('delivery_id')->primary();
                $table->string('event_class');
            });
        }
    });
    exit($app->handleCommand(new ArgvInput));
}

$app->handleRequest(Request::capture());
