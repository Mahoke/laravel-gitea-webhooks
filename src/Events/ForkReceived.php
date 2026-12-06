<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\ForkPayload;

final readonly class ForkReceived extends WebhookReceived
{
    public function typedPayload(): ForkPayload
    {
        return new ForkPayload($this->payload());
    }
}
