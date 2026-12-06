<?php

declare(strict_types=1);

use Mahoke\GiteaWebhooks\GiteaEventResolver;
use Mahoke\GiteaWebhooks\GiteaSignatureValidator;
use Mahoke\GiteaWebhooks\GiteaWebhookCall;
use Mahoke\GiteaWebhooks\ProcessGiteaWebhook;
use Spatie\WebhookClient\WebhookProfile\ProcessEverythingWebhookProfile;
use Spatie\WebhookClient\WebhookResponse\DefaultRespondsTo;

return [
    'path' => 'webhooks/gitea',
    'allow_get' => false,
    'endpoints' => [
        'default' => ['signing_secret' => env('GITEA_WEBHOOK_SECRET')],
    ],
    'defaults' => [
        'signature_header_name' => 'X-Gitea-Signature',
        'signature_validator' => GiteaSignatureValidator::class,
        'webhook_profile' => ProcessEverythingWebhookProfile::class,
        'webhook_response' => DefaultRespondsTo::class,
        'webhook_model' => GiteaWebhookCall::class,
        'process_webhook_job' => ProcessGiteaWebhook::class,
        'event_resolver' => GiteaEventResolver::class,
        'store_headers' => ['X-Gitea-Hook-Installation-Target-Type'],
    ],
];
