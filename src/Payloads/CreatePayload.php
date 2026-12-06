<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class CreatePayload extends Payload
{
    public function sha(): string
    {
        return $this->field('sha', 'string');
    }

    public function ref(): string
    {
        return $this->field('ref', 'string');
    }

    public function refType(): string
    {
        return $this->field('ref_type', 'string');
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
