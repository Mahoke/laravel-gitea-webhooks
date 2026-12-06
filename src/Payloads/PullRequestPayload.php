<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class PullRequestPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    public function before(): ?string
    {
        return $this->field('before', 'string', true);
    }

    public function after(): ?string
    {
        return $this->field('after', 'string', true);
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
    public function pullRequest(): ?array
    {
        return $this->field('pull_request', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function requestedReviewer(): ?array
    {
        return $this->field('requested_reviewer', 'array', true);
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

    /** @return array<array-key, mixed>|null */
    public function review(): ?array
    {
        return $this->field('review', 'array', true);
    }
}
