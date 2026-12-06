<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

final readonly class PackagePayload extends Payload
{
    public function action(): string
    {
        return $this->field('action', 'string');
    }

    /** @return array<array-key, mixed>|null */
    public function repository(): ?array
    {
        return $this->field('repository', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function package(): ?array
    {
        return $this->field('package', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function organization(): ?array
    {
        return $this->field('organization', 'array', true);
    }

    /** @return array<array-key, mixed>|null */
    public function sender(): ?array
    {
        return $this->field('sender', 'array', true);
    }
}
