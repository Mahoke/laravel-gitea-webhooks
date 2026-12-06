<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type ChangesPayloadData from WireShapes
 * @phpstan-import-type CommentData from WireShapes
 * @phpstan-import-type IssueData from WireShapes
 * @phpstan-import-type IssueCommentPayloadData from WireShapes
 * @phpstan-import-type PullRequestData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 *
 * @extends ShapedPayload<IssueCommentPayloadData>
 */
final readonly class IssueCommentPayload extends ShapedPayload
{
    public function action(): string
    {
        return $this->toArray()['action'];
    }

    /** @return IssueData|null */
    public function issue(): ?array
    {
        return $this->toArray()['issue'];
    }

    /** @return PullRequestData|null */
    public function pullRequest(): ?array
    {
        return $this->toArray()['pull_request'] ?? null;
    }

    /** @return CommentData|null */
    public function comment(): ?array
    {
        return $this->toArray()['comment'];
    }

    /** @return ChangesPayloadData|null */
    public function changes(): ?array
    {
        return $this->toArray()['changes'] ?? null;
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

    public function isPull(): bool
    {
        return $this->toArray()['is_pull'];
    }
}
