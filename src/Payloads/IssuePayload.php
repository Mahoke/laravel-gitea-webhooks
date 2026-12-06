<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type ChangesPayloadData from WireShapes
 * @phpstan-import-type IssueData from WireShapes
 * @phpstan-import-type IssuePayloadData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 *
 * @extends ShapedPayload<IssuePayloadData>
 */
final readonly class IssuePayload extends ShapedPayload
{
    public function action(): string
    {
        return $this->toArray()['action'];
    }

    public function number(): int
    {
        return $this->toArray()['number'];
    }

    /** @return ChangesPayloadData|null */
    public function changes(): ?array
    {
        return $this->toArray()['changes'] ?? null;
    }

    /** @return IssueData|null */
    public function issue(): ?array
    {
        return $this->toArray()['issue'];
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

    public function commitId(): string
    {
        return $this->toArray()['commit_id'];
    }
}
