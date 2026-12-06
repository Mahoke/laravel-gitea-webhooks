<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type ActionWorkflowJobData from WireShapes
 * @phpstan-import-type OrganizationData from WireShapes
 * @phpstan-import-type PullRequestData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 * @phpstan-import-type WorkflowJobPayloadData from WireShapes
 *
 * @extends ShapedPayload<WorkflowJobPayloadData>
 */
final readonly class WorkflowJobPayload extends ShapedPayload
{
    public function action(): string
    {
        return $this->toArray()['action'];
    }

    /** @return ActionWorkflowJobData|null */
    public function workflowJob(): ?array
    {
        return $this->toArray()['workflow_job'];
    }

    /** @return PullRequestData|null */
    public function pullRequest(): ?array
    {
        return $this->toArray()['pull_request'] ?? null;
    }

    /** @return OrganizationData|null */
    public function organization(): ?array
    {
        return $this->toArray()['organization'] ?? null;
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
}
