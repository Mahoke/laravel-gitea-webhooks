<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class WorkflowRunPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    public function workflow(): ?JsonObject
    {
        return $this->field('workflow', 'object', true);
    }

    public function workflowRun(): ?JsonObject
    {
        return $this->field('workflow_run', 'object', true);
    }

    public function pullRequest(): ?JsonObject
    {
        return $this->field('pull_request', 'object', true);
    }

    public function organization(): ?JsonObject
    {
        return $this->field('organization', 'object', true);
    }

    public function repository(): ?JsonObject
    {
        return $this->field('repository', 'object', true);
    }

    public function sender(): ?JsonObject
    {
        return $this->field('sender', 'object', true);
    }
}
