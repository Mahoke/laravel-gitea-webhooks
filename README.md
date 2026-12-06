# Gitea webhooks for Laravel

Receive native Gitea webhooks with Spatie Webhook Client. The package verifies each delivery, stores the original signed JSON, and dispatches a typed Laravel event through a queue job. It requires PHP 8.3+, Laravel 13 and Spatie Webhook Client 3.7+. The verified Gitea baseline is v28.4.0.

## Install

Add the private GitHub repository to the consuming application's Composer configuration. Composer uses an SSH key with read access to that repository.

~~~sh
composer config repositories.gitea-webhooks git git@github.com:Mahoke/laravel-gitea-webhooks.git
composer require mahoke/laravel-gitea-webhooks:dev-main
php artisan vendor:publish --tag=gitea-webhooks-config
php artisan migrate
php artisan queue:work
~~~

Set a strong random GITEA_WEBHOOK_SECRET in the application's environment. In Gitea, create a webhook of type **Gitea** pointing to **/webhooks/gitea/default**, choose **POST** and **application/json**, and enter the same secret. Select **All Events** or the events your application consumes.

## Configure receivers

Add entries under endpoints in the published configuration. Each entry overrides the shared defaults. The key is part of the receiver URL and scopes the delivery ID. Use a separate secret per source and keep URL keys stable while jobs are queued.

~~~php
'endpoints' => [
    'default' => ['signing_secret' => env('GITEA_WEBHOOK_SECRET')],
    'homelab' => [
        'signing_secret' => env('GITEA_HOMELAB_WEBHOOK_SECRET'),
        'webhook_profile' => \App\Webhooks\HomelabProfile::class,
        'event_resolver' => \App\Webhooks\HomelabEventResolver::class,
    ],
],
~~~

| Option | Contract |
| --- | --- |
| signature_validator | Spatie SignatureValidator. The default verifies Gitea's hex HMAC-SHA256. |
| webhook_profile | Spatie WebhookProfile. Return false to acknowledge and skip a delivery after signature verification. |
| webhook_response | Spatie RespondsToWebhook. The default acknowledges with HTTP 200. |
| webhook_model | Extend GiteaWebhookCall to keep the default job and replay command compatible. |
| process_webhook_job | Extend Spatie ProcessWebhookJob. Extend ProcessGiteaWebhook to retain the built-in processing contract. |
| event_resolver | Implement Mahoke\GiteaWebhooks\EventResolver or extend GiteaEventResolver. |
| signature_header_name | Set the signature header used by the validator. |
| store_headers | List the extra HTTP headers to retain. The defaults omit credentials and signatures. |

The default path is configurable. POST supports JSON and form-encoded JSON in the payload field. Set allow_get to true to accept Gitea's GET query parameter mode. Prefer POST because GET query payloads may be written to reverse proxy access logs. For all three transports, the v28.4.0 sender signs the same original JSON bytes. [Gitea sender](https://github.com/go-gitea/gitea/blob/0b5dfdeeeaadf6350314246c5936b53cce38170c/services/webhook/deliver.go)

## Listen for events

~~~php
use Illuminate\Support\Facades\Event;
use Mahoke\GiteaWebhooks\Events\WorkflowJobReceived;

Event::listen(WorkflowJobReceived::class, function (WorkflowJobReceived $event): void {
    $payload = $event->payload();
    $action = $payload->action();
    $jobName = $payload->workflowJob()['name'] ?? null;
    // Process the job state and conclusion.
});
~~~

The event-specific classes expose the delivery and its complete payload. The delivery retains the normalized event, specific event type, nullable action, delivery ID, selected headers and exact signed JSON. Payload arrays retain unknown fields. Unknown types dispatch UnknownWebhookReceived. If a sender omits X-Gitea-Event-Type, the package uses X-Gitea-Event and can only resolve what that header identifies.

`payload()` provides read-only accessors for the top-level fields of the 14 Go
payload structs used by Gitea v28.4.0. Related events share the same payload class.
Accessors return PHP arrays with named PHPStan shapes derived from the upstream
structs. For example, PHPStan knows that a commit's `author.username` is a string
when its author is present, and that `added` is a list of strings or null.
`toArray()` returns the complete event-specific shape, including additional
fields received on the wire. Optional keys can be absent, and nullable fields
can contain null. Creating a typed payload validates the known fields recursively
and reports the field path if validation fails. The original signed JSON is
available as `$payload->signedBody`. Existing listeners that read the array via `$event->payload()` should switch to `$event->rawPayload()`.

PHPStan can widen the large repository shape after successive optional-key checks.
When reading several optional repository fields together, destructuring with
defaults preserves their individual types, as in the [listener type tests](tests/types/payloads.php).

The database scopes deduplication to the endpoint and X-Gitea-Delivery. The default job claims the row and dispatches the Laravel event in one transaction. A thrown synchronous listener rolls back the claim. Queue retries can try again. External side effects and queued listeners need their own idempotency because they can outlive that transaction. Use Laravel's after-commit dispatch for listeners that depend on committed database state.

~~~sh
php artisan gitea-webhooks:replay default DELIVERY_ID
php artisan gitea-webhooks:replay default DELIVERY_ID --force
~~~

A successful delivery remains complete on a normal replay. The force flag processes it again. Keep endpoint configuration available for outstanding deliveries. Configure request size limits at the edge and schedule pruning only after your queue and replay retention window.

## Coverage

The pinned manifest records all 26 event types from Gitea's AllEvents(), their normalized headers, emitted actions and top-level JSON fields. PHPUnit exercises all 57 event/action combinations with source-derived payloads, and additionally verifies receipt, routing, persistence, duplicate handling, extension points and failure recovery. The homelab exercise triggers the same matrix through Gitea's API and a real Actions runner. See [source inventory](tests/fixtures/gitea-v28.4.0.json), [event mapping](src/GiteaEventResolver.php), and [webhook event coverage](docs/webhook-event-coverage.md).

For every observed combination, the live receiver compares each typed accessor
and the complete decoded payload with the signed JSON. The driver also checks the
live JSON field types against the source inventory.

~~~sh
composer install
composer test
composer quality
composer analyse
composer coverage
python tools/verify-upstream.py /path/to/gitea-v28.4.0
python tools/payload-shapes.py /path/to/gitea-v28.4.0
~~~

Run `composer fix` to apply Laravel Pint's formatting rules. PHPStan runs at level 8. The coverage command requires Xdebug and gates on line, branch and path coverage for src/. The live driver creates a unique organization and contributor for its synthetic scenarios. Use it with a disposable Gitea instance and a runner with the linux label. See [homelab runbook](tools/live/README.md).
