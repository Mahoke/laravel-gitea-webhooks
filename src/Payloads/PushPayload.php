<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type PayloadCommitData from WireShapes
 * @phpstan-import-type PushPayloadData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 *
 * @extends ShapedPayload<PushPayloadData>
 */
final readonly class PushPayload extends ShapedPayload
{
    public function ref(): string
    {
        return $this->toArray()['ref'];
    }

    public function before(): string
    {
        return $this->toArray()['before'];
    }

    public function after(): string
    {
        return $this->toArray()['after'];
    }

    public function compareUrl(): string
    {
        return $this->toArray()['compare_url'];
    }

    /** @return list<PayloadCommitData|null>|null */
    public function commits(): ?array
    {
        return $this->toArray()['commits'];
    }

    public function totalCommits(): int
    {
        return $this->toArray()['total_commits'];
    }

    /** @return PayloadCommitData|null */
    public function headCommit(): ?array
    {
        return $this->toArray()['head_commit'];
    }

    /** @return RepositoryData|null */
    public function repository(): ?array
    {
        return $this->toArray()['repository'];
    }

    /** @return UserData|null */
    public function pusher(): ?array
    {
        return $this->toArray()['pusher'];
    }

    /** @return UserData|null */
    public function sender(): ?array
    {
        return $this->toArray()['sender'];
    }
}
