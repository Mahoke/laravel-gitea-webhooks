<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WorkflowRunPayload;

final readonly class WorkflowRunReceived extends WebhookReceived
{
    public function payload(): WorkflowRunPayload
    {
        return WorkflowRunPayload::fromJson($this->delivery->signed_body);
    }
}
