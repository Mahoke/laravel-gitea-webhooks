<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class WikiPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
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

    public function page(): string
    {
        return $this->field('page', 'string');
    }

    public function comment(): string
    {
        return $this->field('comment', 'string');
    }
}
