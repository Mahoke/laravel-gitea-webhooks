<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type ChangesPayloadData from WireShapes
 * @phpstan-import-type PullRequestData from WireShapes
 * @phpstan-import-type PullRequestPayloadData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type ReviewPayloadData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 *
 * @extends ShapedPayload<PullRequestPayloadData>
 */
final readonly class PullRequestPayload extends ShapedPayload
{
    public function action(): string
    {
        return $this->toArray()['action'];
    }

    public function before(): ?string
    {
        return $this->toArray()['before'] ?? null;
    }

    public function after(): ?string
    {
        return $this->toArray()['after'] ?? null;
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

    /** @return PullRequestData|null */
    public function pullRequest(): ?array
    {
        return $this->toArray()['pull_request'];
    }

    /** @return UserData|null */
    public function requestedReviewer(): ?array
    {
        return $this->toArray()['requested_reviewer'];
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

    /** @return ReviewPayloadData|null */
    public function review(): ?array
    {
        return $this->toArray()['review'];
    }
}
