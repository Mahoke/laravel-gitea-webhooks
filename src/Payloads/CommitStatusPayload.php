<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class CommitStatusPayload extends Payload
{
    public function commit(): ?JsonObject
    {
        return $this->field('commit', 'object', true);
    }

    public function context(): string
    {
        return $this->field('context', 'string');
    }

    public function createdAt(): string
    {
        return $this->field('created_at', 'string');
    }

    public function description(): string
    {
        return $this->field('description', 'string');
    }

    public function id(): int
    {
        return $this->field('id', 'int');
    }

    public function repository(): ?JsonObject
    {
        return $this->field('repository', 'object', true);
    }

    public function sender(): ?JsonObject
    {
        return $this->field('sender', 'object', true);
    }

    public function sha(): string
    {
        return $this->field('sha', 'string');
    }

    public function state(): string
    {
        return $this->field('state', 'string');
    }

    public function targetUrl(): string
    {
        return $this->field('target_url', 'string');
    }

    public function updatedAt(): ?string
    {
        return $this->field('updated_at', 'string', true);
    }
}
