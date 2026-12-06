<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\CommitStatusPayload;

final readonly class CommitStatusReceived extends WebhookReceived
{
    public function typedPayload(): CommitStatusPayload
    {
        return CommitStatusPayload::fromJson($this->delivery->signed_body);
    }
}
