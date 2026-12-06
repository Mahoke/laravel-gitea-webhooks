<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type ChangesPayloadData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type RepositoryPayloadData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 *
 * @extends ShapedPayload<RepositoryPayloadData>
 */
final readonly class RepositoryPayload extends ShapedPayload
{
    public function action(): string
    {
        return $this->toArray()['action'];
    }

    /** @return RepositoryData|null */
    public function repository(): ?array
    {
        return $this->toArray()['repository'];
    }

    /** @return UserData|null */
    public function organization(): ?array
    {
        return $this->toArray()['organization'];
    }

    /** @return UserData|null */
    public function sender(): ?array
    {
        return $this->toArray()['sender'];
    }

    /** @return ChangesPayloadData|null */
    public function changes(): ?array
    {
        return $this->toArray()['changes'] ?? null;
    }
}
