<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class WorkflowJobPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    /** @return array<array-key, mixed>|null */
    public function workflowJob(): ?array
    {
        return $this->field('workflow_job', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function pullRequest(): ?array
    {
        return $this->field('pull_request', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function organization(): ?array
    {
        return $this->field('organization', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function repository(): ?array
    {
        return $this->field('repository', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function sender(): ?array
    {
        return $this->field('sender', 'array', true);
    }
}
