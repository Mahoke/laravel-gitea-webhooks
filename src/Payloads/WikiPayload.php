<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 * @phpstan-import-type WikiPayloadData from WireShapes
 *
 * @extends ShapedPayload<WikiPayloadData>
 */
final readonly class WikiPayload extends ShapedPayload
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
    public function sender(): ?array
    {
        return $this->toArray()['sender'];
    }

    public function page(): string
    {
        return $this->toArray()['page'];
    }

    public function comment(): string
    {
        return $this->toArray()['comment'];
    }
}
