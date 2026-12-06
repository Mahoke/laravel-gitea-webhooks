<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class WorkflowJobPayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    public function workflowJob(): ?JsonObject
    {
        return $this->field('workflow_job', 'object', true);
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
