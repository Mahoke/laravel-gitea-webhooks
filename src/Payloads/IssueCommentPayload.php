<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class IssueCommentPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    /** @return array<array-key, mixed>|null */
    public function issue(): ?array
    {
        return $this->field('issue', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function pullRequest(): ?array
    {
        return $this->field('pull_request', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function comment(): ?array
    {
        return $this->field('comment', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function changes(): ?array
    {
        return $this->field('changes', 'array', true);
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

    public function isPull(): bool
    {
        return $this->field('is_pull', 'boolean');
    }
}
