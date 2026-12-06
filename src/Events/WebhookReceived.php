<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\GiteaWebhookCall;

abstract readonly class WebhookReceived
{
    public function __construct(public GiteaWebhookCall $delivery) {}

    /** @return array<array-key, mixed> */
    public function payload(): array
    {
        return $this->delivery->payload;
    }
}
