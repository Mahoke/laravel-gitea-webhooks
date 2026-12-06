<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\RepositoryPayload;

final readonly class RepositoryReceived extends WebhookReceived
{
    public function typedPayload(): RepositoryPayload
    {
        return RepositoryPayload::fromJson($this->delivery->signed_body);
    }
}
