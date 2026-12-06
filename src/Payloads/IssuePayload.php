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
        return $this->field('number', 'integer');
    }

    /** @return array<array-key, mixed>|null */
    public function changes(): ?array
    {
        return $this->field('changes', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function issue(): ?array
    {
        return $this->field('issue', 'array', true);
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

    public function commitId(): string
    {
        return $this->field('commit_id', 'string');
    }
}
