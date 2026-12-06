<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class IssueCommentPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    public function issue(): ?JsonObject
    {
        return $this->field('issue', 'object', true);
    }

    public function pullRequest(): ?JsonObject
    {
        return $this->field('pull_request', 'object', true);
    }

    public function comment(): ?JsonObject
    {
        return $this->field('comment', 'object', true);
    }

    public function changes(): ?JsonObject
    {
        return $this->field('changes', 'object', true);
    }

    public function repository(): ?JsonObject
    {
        return $this->field('repository', 'object', true);
    }

    public function sender(): ?JsonObject
    {
        return $this->field('sender', 'object', true);
    }

    public function isPull(): bool
    {
        return $this->field('is_pull', 'bool');
    }
}
