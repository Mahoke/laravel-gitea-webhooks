<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Mahoke\GiteaWebhooks\EventResolver;
use Mahoke\GiteaWebhooks\Events\IssueAssignmentReceived;
use Mahoke\GiteaWebhooks\Events\PushReceived;
use Mahoke\GiteaWebhooks\Events\UnknownWebhookReceived;
use Mahoke\GiteaWebhooks\Events\WebhookReceived;
use Mahoke\GiteaWebhooks\GiteaEventResolver;
use Mahoke\GiteaWebhooks\GiteaWebhookCall;
use Mahoke\GiteaWebhooks\GiteaWebhookServiceProvider;
use Mahoke\GiteaWebhooks\ProcessGiteaWebhook;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\WebhookClient\WebhookClientServiceProvider;
use Spatie\WebhookClient\WebhookConfig;
use Spatie\WebhookClient\WebhookProfile\WebhookProfile;
use Spatie\WebhookClient\WebhookResponse\RespondsToWebhook;
use Symfony\Component\HttpFoundation\Response;

final class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [WebhookClientServiceProvider::class, GiteaWebhookServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('gitea-webhooks.allow_get', true);
        $app['config']->set('gitea-webhooks.endpoints', [
            'default' => ['signing_secret' => 'test-secret'],
            'second' => ['signing_secret' => 'secondary-secret'],
            'empty' => ['signing_secret' => null],
        ]);
        $app['config']->set('queue.default', 'sync');
    }

    #[DataProvider('upstreamEvents')]
    public function test_deliveries_map_to_typed_events(string $type, string $event, ?string $action, array $payload, string $class): void
    {
        $seen = [];
        Event::listen($class, static function (WebhookReceived $event) use (&$seen): void {
            $seen[] = $event;
        });

        $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
        $this->sendWebhook($body, event: $event, type: $type)->assertOk();

        self::assertCount(1, $seen);
        $delivery = $seen[0]->delivery;
        self::assertSame($payload, $seen[0]->rawPayload());
        self::assertSame($event, $delivery->event_name);
        self::assertSame($type, $delivery->event_type);
        self::assertSame($action, $delivery->action);
        self::assertSame($body, $delivery->signed_body);
        self::assertSame(['x-gitea-hook-installation-target-type' => ['repository']], $delivery->headers);
        $this->assertDatabaseCount('gitea_webhook_calls', 1);
    }

    public static function upstreamEvents(): iterable
    {
        $manifest = json_decode(file_get_contents(__DIR__.'/fixtures/gitea-v28.4.0.json'), true, flags: JSON_THROW_ON_ERROR);
        $fixtures = json_decode(file_get_contents(__DIR__.'/fixtures/payloads.json'), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(array_keys($manifest['events']), array_keys(GiteaEventResolver::TYPES));

        foreach ($manifest['events'] as $type => $contract) {
            foreach ($contract['actions'] as $action) {
                $payload = $fixtures[$contract['struct']];
                if ($action !== null) {
                    $payload['action'] = $action;
                }
                yield $type.($action === null ? '' : '.'.$action) => [$type, $contract['header'], $action, $payload, 'Mahoke\GiteaWebhooks\Events\\'.$contract['class']];
            }
        }
    }

    public function test_verifies_form_and_opt_in_get_against_original_json(): void
    {
        Event::fake([PushReceived::class]);
        $json = " {\n \"ref\": \" café + % \"\n}\n";
        $encoded = http_build_query(['payload' => $json]);
        $this->sendWebhook($encoded, signed: $json, contentType: 'application/x-www-form-urlencoded')->assertOk();
        $this->sendWebhook('', signed: $json, path: 'default?'.$encoded, id: 'get', method: 'GET')->assertOk();
        $this->sendWebhook($encoded, id: 'raw-form', contentType: 'application/x-www-form-urlencoded')->assertUnauthorized();

        $rows = (new GiteaWebhookCall)->newQuery()->orderBy('id')->get();
        self::assertSame([$json, $json], $rows->pluck('signed_body')->all());
        self::assertSame(' café + % ', $rows[1]->payload['ref']);
        self::assertStringNotContainsString('payload=', $rows[1]->url);
        Event::assertDispatchedTimes(PushReceived::class, 2);
    }

    public function test_rejects_invalid_requests_without_storing_them(): void
    {
        $this->sendWebhook('{}', signed: '{"tampered":true}')->assertUnauthorized();
        $this->sendWebhook('{}', secret: null)->assertUnauthorized();
        $this->sendWebhook('{}', path: 'empty')->assertUnauthorized();
        $this->sendWebhook('{}', path: 'unknown')->assertNotFound();
        $this->sendWebhook('{}', contentType: 'text/plain')->assertStatus(415);
        $this->sendWebhook('payload%5B%5D=bad', contentType: 'application/x-www-form-urlencoded')->assertBadRequest();
        $this->sendWebhook('{')->assertBadRequest();
        $this->sendWebhook('[]')->assertBadRequest();
        $this->sendWebhook('null')->assertBadRequest();
        $this->sendWebhook('{}', id: '')->assertBadRequest();
        $this->sendWebhook('{}', id: 'invalid id')->assertBadRequest();
        $this->sendWebhook('{}', event: '')->assertBadRequest();
        $this->sendWebhook('{}', type: '')->assertBadRequest();
        $this->assertDatabaseEmpty('gitea_webhook_calls');
    }

    public function test_duplicates_are_scoped_and_conflicting_deliveries_are_rejected(): void
    {
        Event::fake([IssueAssignmentReceived::class]);
        $body = '{"action":"assigned"}';
        $this->sendWebhook($body, event: 'issues', type: 'issue_assign')->assertOk();
        $this->sendWebhook($body, event: 'issues', type: 'issue_assign')->assertOk();
        $this->sendWebhook('{}', event: 'issues', type: 'issue_assign')->assertConflict();
        $this->sendWebhook($body, event: 'other', type: 'issue_assign')->assertConflict();
        $this->sendWebhook($body, event: 'issues', type: 'issue_label')->assertConflict();
        $this->sendWebhook($body, path: 'second', event: 'issues', type: 'issue_assign')->assertUnauthorized();
        $this->sendWebhook($body, path: 'second', event: 'issues', type: 'issue_assign', secret: 'secondary-secret')->assertOk();

        Event::assertDispatchedTimes(IssueAssignmentReceived::class, 2);
        $this->assertDatabaseCount('gitea_webhook_calls', 2);
    }

    public function test_missing_specific_header_and_new_event_types_stay_usable(): void
    {
        Event::fake([PushReceived::class, UnknownWebhookReceived::class]);
        $this->sendWebhook('{}', type: null)->assertOk();
        $this->sendWebhook('{"action":42,"extra":{"future":true}}', type: 'future', id: 'future')->assertOk();

        $this->sendWebhook('{"changed":true}', type: null)->assertConflict();
        Event::assertDispatched(PushReceived::class);
        Event::assertDispatched(UnknownWebhookReceived::class, static fn ($event) => $event->delivery->action === null && $event->rawPayload()['extra'] === ['future' => true]);
    }

    public function test_configured_classes_are_used_per_endpoint(): void
    {
        config(['gitea-webhooks.endpoints.second' => [
            'signing_secret' => 'secondary-secret',
            'webhook_profile' => SkipProfile::class,
            'webhook_response' => AcceptedResponse::class,
        ]]);
        config(['gitea-webhooks.endpoints.default.event_resolver' => CustomResolver::class]);
        Event::fake([CustomEvent::class]);

        $this->sendWebhook('{}', path: 'second', secret: 'secondary-secret')->assertAccepted();
        $this->assertDatabaseEmpty('gitea_webhook_calls');

        $this->sendWebhook('{}')->assertOk();
        Event::assertDispatched(CustomEvent::class);
    }

    public function test_replay_recovers_failed_listeners_and_force_replays_completed_calls(): void
    {
        $attempts = 0;
        Event::listen(PushReceived::class, static function () use (&$attempts): void {
            if (++$attempts === 1) {
                throw new RuntimeException('Transient failure');
            }
        });

        $this->sendWebhook('{}')->assertInternalServerError();
        $this->assertDatabaseHas('gitea_webhook_calls', ['delivery_id' => 'id-1', 'processed_at' => null]);

        $this->artisan('gitea-webhooks:replay default missing')->assertFailed();
        $this->artisan('gitea-webhooks:replay default id-1')->assertSuccessful();
        $this->artisan('gitea-webhooks:replay default id-1')->assertSuccessful();
        self::assertSame(2, $attempts);
        $this->artisan('gitea-webhooks:replay default id-1 --force')->assertSuccessful();
        self::assertSame(3, $attempts);
    }

    public function test_database_queue_restores_the_configured_job_and_model(): void
    {
        Schema::create('jobs', static function (Blueprint $table): void {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
        config([
            'queue.default' => 'database',
            'gitea-webhooks.endpoints.default.webhook_model' => CustomCall::class,
            'gitea-webhooks.endpoints.default.process_webhook_job' => CustomJob::class,
        ]);
        Event::fake([PushReceived::class]);

        $this->sendWebhook('{}')->assertOk();
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseHas('gitea_webhook_calls', ['delivery_id' => 'id-1', 'processed_at' => null]);
        Event::assertNotDispatched(PushReceived::class);

        $this->artisan('queue:work database --once --sleep=0')->assertSuccessful();
        Event::assertDispatched(PushReceived::class, static fn (PushReceived $event) => $event->delivery instanceof CustomCall);
        $this->assertDatabaseEmpty('jobs');
    }

    private function sendWebhook(
        string $body,
        ?string $signed = null,
        string $path = 'default',
        string $event = 'push',
        ?string $type = 'push',
        ?string $secret = 'test-secret',
        string $id = 'id-1',
        string $contentType = 'application/json',
        string $method = 'POST',
    ): TestResponse {
        $headers = [
            'CONTENT_TYPE' => $contentType,
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer omitted',
            'HTTP_X_GITEA_EVENT' => $event,
            'HTTP_X_GITEA_DELIVERY' => $id,
            'HTTP_X_GITEA_HOOK_INSTALLATION_TARGET_TYPE' => 'repository',
        ];
        if ($type !== null) {
            $headers['HTTP_X_GITEA_EVENT_TYPE'] = $type;
        }
        if ($secret !== null) {
            $headers['HTTP_X_GITEA_SIGNATURE'] = hash_hmac('sha256', $signed ?? $body, $secret);
        }

        return $this->call($method, '/webhooks/gitea/'.$path, server: $headers, content: $body);
    }
}

final class SkipProfile implements WebhookProfile
{
    public function shouldProcess(Request $request): bool
    {
        return false;
    }
}

final class AcceptedResponse implements RespondsToWebhook
{
    public function respondToValidWebhook(Request $request, WebhookConfig $config): Response
    {
        return new Response('', 202);
    }
}

final class CustomResolver implements EventResolver
{
    public function resolve(GiteaWebhookCall $call): object
    {
        return new CustomEvent;
    }
}

final class CustomEvent {}

final class CustomCall extends GiteaWebhookCall {}

final class CustomJob extends ProcessGiteaWebhook {}
