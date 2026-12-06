<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\PushPayload;

final readonly class PushReceived extends WebhookReceived
{
    public function typedPayload(): PushPayload
    {
        return PushPayload::fromJson($this->delivery->signed_body);
    }
}
