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

    /** @return list<array<array-key, mixed>|null>|null */
    public function commits(): ?array
    {
        return $this->objectList('commits');
    }

    public function totalCommits(): int
    {
        return $this->field('total_commits', 'integer');
    }

    /** @return array<array-key, mixed>|null */
    public function headCommit(): ?array
    {
        return $this->field('head_commit', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function repository(): ?array
    {
        return $this->field('repository', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function pusher(): ?array
    {
        return $this->field('pusher', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function sender(): ?array
    {
        return $this->field('sender', 'array', true);
    }
}
