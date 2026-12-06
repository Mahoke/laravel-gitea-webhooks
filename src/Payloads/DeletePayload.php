<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type DeletePayloadData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 *
 * @extends ShapedPayload<DeletePayloadData>
 */
final readonly class DeletePayload extends ShapedPayload
{
    public function ref(): string
    {
        return $this->toArray()['ref'];
    }

    public function refType(): string
    {
        return $this->toArray()['ref_type'];
    }

    public function pusherType(): string
    {
        return $this->toArray()['pusher_type'];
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
