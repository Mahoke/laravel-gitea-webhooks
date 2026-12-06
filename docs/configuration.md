# Configuration and replay

Publish the configuration to customize receiver URLs, signing secrets and handler classes.

~~~sh
php artisan vendor:publish --tag=gitea-webhooks-config
~~~

In `config/gitea-webhooks.php`, each entry in `endpoints` inherits the shared `defaults`. For example, this adds a receiver at `/webhooks/gitea/releases` with its own secret and webhook profile:

~~~php
'endpoints' => [
    'default' => ['signing_secret' => env('GITEA_WEBHOOK_SECRET')],
    'releases' => [
        'signing_secret' => env('GITEA_RELEASES_WEBHOOK_SECRET'),
        'webhook_profile' => \App\Webhooks\ReleaseProfile::class,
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

Set `path` to change the route prefix. POST accepts JSON or form-encoded JSON in the `payload` field. Set `allow_get` to enable GET deliveries. GET includes the payload in the URL, which reverse proxies may log.

## Replay a delivery

~~~sh
php artisan gitea-webhooks:replay default DELIVERY_ID
~~~

Use the value of the `X-Gitea-Delivery` header for `DELIVERY_ID`. Deliveries are deduplicated per endpoint. Use `--force` to process a completed delivery again. Keep endpoint configuration available while jobs are queued and make external side effects in listeners idempotent.
