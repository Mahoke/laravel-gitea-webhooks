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
        return $this->field('number', 'int');
    }

    public function changes(): ?JsonObject
    {
        return $this->field('changes', 'object', true);
    }

    public function pullRequest(): ?JsonObject
    {
        return $this->field('pull_request', 'object', true);
    }

    public function requestedReviewer(): ?JsonObject
    {
        return $this->field('requested_reviewer', 'object', true);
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

    public function review(): ?JsonObject
    {
        return $this->field('review', 'object', true);
    }
}
