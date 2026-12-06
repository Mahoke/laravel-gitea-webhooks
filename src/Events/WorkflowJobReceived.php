<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WorkflowJobPayload;

final readonly class WorkflowJobReceived extends WebhookReceived
{
    public function typedPayload(): WorkflowJobPayload
    {
        return WorkflowJobPayload::fromJson($this->delivery->signed_body);
    }
}
