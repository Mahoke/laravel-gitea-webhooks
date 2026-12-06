<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class DeletePayload extends Payload
{
    public function ref(): string
    {
        return $this->field('ref', 'string');
    }

    public function refType(): string
    {
        return $this->field('ref_type', 'string');
    }

    public function pusherType(): string
    {
        return $this->field('pusher_type', 'string');
    }

    /** @return array<array-key, mixed>|null */
    public function repository(): ?array
    {
        return $this->field('repository', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function sender(): ?array
    {
        return $this->field('sender', 'array', true);
    }
}
