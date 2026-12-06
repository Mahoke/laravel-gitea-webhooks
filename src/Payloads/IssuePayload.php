<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class IssuePayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    public function number(): int
    {
        return $this->field('number', 'int');
    }

    public function changes(): ?JsonObject
    {
        return $this->field('changes', 'object', true);
    }

    public function issue(): ?JsonObject
    {
        return $this->field('issue', 'object', true);
    }

    public function repository(): ?JsonObject
    {
        return $this->field('repository', 'object', true);
    }

    public function sender(): ?JsonObject
    {
        return $this->field('sender', 'object', true);
    }

    public function commitId(): string
    {
        return $this->field('commit_id', 'string');
    }
}
