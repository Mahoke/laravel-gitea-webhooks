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

        $manifest = json_decode(
            file_get_contents(dirname(__DIR__, 2).'/tests/fixtures/gitea-v28.4.0.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $contract = $manifest['events'][$event->delivery->event_type];
        $wire = json_decode($event->delivery->signed_body, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        $asJson = static fn (mixed $value): string => json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        $payload = $event->typedPayload();
        $expectedClass = 'Mahoke\\GiteaWebhooks\\Payloads\\'.$contract['struct'];
        if ($payload::class !== $expectedClass || $asJson($payload->fields()) !== $asJson($wire)) {
            throw new RuntimeException('Typed payload class or raw round trip differs from the Gitea delivery.');
        }

        foreach ($contract['fields'] as $name => $field) {
            $method = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $name))));
            if ($asJson($payload->{$method}()) !== $asJson($wire->{$name} ?? null)) {
                throw new RuntimeException("Typed payload field {$name} differs from the Gitea delivery.");
            }
        }

        $event->delivery->getConnection()->table('live_dispatches')->insert([
            'delivery_id' => $event->delivery->delivery_id,
            'event_class' => $class,
            'payload_class' => $payload::class,
            'verified_fields' => json_encode(array_keys($contract['fields']), JSON_THROW_ON_ERROR),
        ]);
    });
});

if (PHP_SAPI === 'cli') {
    $app->booted(static function (): void {
        if (! Schema::hasTable('live_dispatches')) {
            Schema::create('live_dispatches', static function (Blueprint $table): void {
                $table->string('delivery_id')->primary();
                $table->string('event_class');
                $table->string('payload_class');
                $table->json('verified_fields');
            });
        }
    });
    exit($app->handleCommand(new ArgvInput));
}

$app->handleRequest(Request::capture());
