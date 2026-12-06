<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\GiteaWebhookCall;
use Mahoke\GiteaWebhooks\Payloads\Payload;

abstract readonly class WebhookReceived
{
    public function __construct(public GiteaWebhookCall $delivery) {}

    /** @return array<array-key, mixed> */
    public function rawPayload(): array
    {
        return $this->delivery->payload;
    }

    public function payload(): Payload
    {
        return Payload::fromJson($this->delivery->signed_body);
    }
}
