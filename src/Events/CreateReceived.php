<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\CreatePayload;

final readonly class CreateReceived extends WebhookReceived
{
    public function typedPayload(): CreatePayload
    {
        return CreatePayload::fromJson($this->delivery->signed_body);
    }
}
