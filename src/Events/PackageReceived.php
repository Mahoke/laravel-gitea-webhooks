<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\PackagePayload;

final readonly class PackageReceived extends WebhookReceived
{
    public function typedPayload(): PackagePayload
    {
        return PackagePayload::fromJson($this->delivery->signed_body);
    }
}
