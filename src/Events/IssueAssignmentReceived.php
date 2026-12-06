<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\IssuePayload;

final readonly class IssueAssignmentReceived extends WebhookReceived
{
    public function typedPayload(): IssuePayload
    {
        return IssuePayload::fromJson($this->delivery->signed_body);
    }
}
