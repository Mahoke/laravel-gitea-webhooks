<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class ForkPayload extends Payload
{
    public function forkee(): ?JsonObject
    {
        return $this->field('forkee', 'object', true);
    }

    public function repository(): ?JsonObject
    {
        return $this->field('repository', 'object', true);
    }

    public function sender(): ?JsonObject
    {
        return $this->field('sender', 'object', true);
    }
}
