<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\IssueCommentPayload;

final readonly class PullRequestCommentReceived extends WebhookReceived
{
    public function typedPayload(): IssueCommentPayload
    {
        return IssueCommentPayload::fromJson($this->delivery->signed_body);
    }
}
