<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WikiPayload;

final readonly class WikiReceived extends WebhookReceived
{
    public function typedPayload(): WikiPayload
    {
        return WikiPayload::fromJson($this->delivery->signed_body);
    }
}
