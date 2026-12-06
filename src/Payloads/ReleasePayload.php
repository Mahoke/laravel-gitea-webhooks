<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type ReleaseData from WireShapes
 * @phpstan-import-type ReleasePayloadData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 *
 * @extends ShapedPayload<ReleasePayloadData>
 */
final readonly class ReleasePayload extends ShapedPayload
{
    public function action(): string
    {
        return $this->toArray()['action'];
    }

    /** @return ReleaseData|null */
    public function release(): ?array
    {
        return $this->toArray()['release'];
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
