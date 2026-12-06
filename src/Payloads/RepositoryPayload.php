<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class RepositoryPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    public function repository(): ?JsonObject
    {
        return $this->field('repository', 'object', true);
    }

    public function organization(): ?JsonObject
    {
        return $this->field('organization', 'object', true);
    }

    public function sender(): ?JsonObject
    {
        return $this->field('sender', 'object', true);
    }

    public function changes(): ?JsonObject
    {
        return $this->field('changes', 'object', true);
    }
}
