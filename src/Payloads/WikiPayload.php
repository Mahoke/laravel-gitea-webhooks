<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class WikiPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    public function repository(): ?JsonObject
    {
        return $this->field('repository', 'object', true);
    }

    public function sender(): ?JsonObject
    {
        return $this->field('sender', 'object', true);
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
