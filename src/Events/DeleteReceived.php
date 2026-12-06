<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\DeletePayload;

final readonly class DeleteReceived extends WebhookReceived
{
    public function typedPayload(): DeletePayload
    {
        return new DeletePayload($this->payload());
    }
}
