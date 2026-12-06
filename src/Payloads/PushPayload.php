<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class PushPayload extends Payload
{
    public function ref(): string
    {
        return $this->field('ref', 'string');
    }

    public function before(): string
    {
        return $this->field('before', 'string');
    }

    public function after(): string
    {
        return $this->field('after', 'string');
    }

    public function compareUrl(): string
    {
        return $this->field('compare_url', 'string');
    }

    /** @return list<JsonObject|null>|null */
    public function commits(): ?array
    {
        return $this->objectList('commits');
    }

    public function totalCommits(): int
    {
        return $this->field('total_commits', 'int');
    }

    public function headCommit(): ?JsonObject
    {
        return $this->field('head_commit', 'object', true);
    }

    public function repository(): ?JsonObject
    {
        return $this->field('repository', 'object', true);
    }

    public function pusher(): ?JsonObject
    {
        return $this->field('pusher', 'object', true);
    }

    public function sender(): ?JsonObject
    {
        return $this->field('sender', 'object', true);
    }
}
