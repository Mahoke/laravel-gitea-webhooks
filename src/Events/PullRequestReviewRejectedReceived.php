<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\PullRequestPayload;

final readonly class PullRequestReviewRejectedReceived extends WebhookReceived
{
    public function typedPayload(): PullRequestPayload
    {
        return PullRequestPayload::fromJson($this->delivery->signed_body);
    }
}
