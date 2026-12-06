<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\ReleasePayload;

final readonly class ReleaseReceived extends WebhookReceived
{
    public function typedPayload(): ReleasePayload
    {
        return new ReleasePayload($this->payload());
    }
}
