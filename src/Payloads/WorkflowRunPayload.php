<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class WorkflowRunPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    /** @return array<array-key, mixed>|null */
    public function workflow(): ?array
    {
        return $this->field('workflow', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function workflowRun(): ?array
    {
        return $this->field('workflow_run', 'array', true);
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
