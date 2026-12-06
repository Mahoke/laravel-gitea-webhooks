<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\GiteaWebhookCall;

/** @template TPayload of array = array<array-key, mixed> */
abstract readonly class WebhookReceived
{
    /** @param GiteaWebhookCall<TPayload> $delivery */
    public function __construct(public GiteaWebhookCall $delivery) {}

    /** @return TPayload */
    public function payload(): array
    {
        return $this->delivery->payload;
    }
}
