<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type CommitStatusPayloadData from WireShapes
 * @phpstan-import-type PayloadCommitData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 *
 * @extends ShapedPayload<CommitStatusPayloadData>
 */
final readonly class CommitStatusPayload extends ShapedPayload
{
    /** @return PayloadCommitData|null */
    public function commit(): ?array
    {
        return $this->toArray()['commit'];
    }

    public function context(): string
    {
        return $this->toArray()['context'];
    }

    public function createdAt(): string
    {
        return $this->toArray()['created_at'];
    }

    public function description(): string
    {
        return $this->toArray()['description'];
    }

    public function id(): int
    {
        return $this->toArray()['id'];
    }

    /** @return RepositoryData|null */
    public function repository(): ?array
    {
        return $this->toArray()['repository'];
    }

    /** @return UserData|null */
    public function sender(): ?array
    {
        return $this->toArray()['sender'];
    }

    public function sha(): string
    {
        return $this->toArray()['sha'];
    }

    public function state(): string
    {
        return $this->toArray()['state'];
    }

    public function targetUrl(): string
    {
        return $this->toArray()['target_url'];
    }

    public function updatedAt(): ?string
    {
        return $this->toArray()['updated_at'];
    }
}
