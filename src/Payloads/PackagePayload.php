<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Payloads;

/**
 * @phpstan-import-type OrganizationData from WireShapes
 * @phpstan-import-type PackageData from WireShapes
 * @phpstan-import-type PackagePayloadData from WireShapes
 * @phpstan-import-type RepositoryData from WireShapes
 * @phpstan-import-type UserData from WireShapes
 *
 * @extends ShapedPayload<PackagePayloadData>
 */
final readonly class PackagePayload extends ShapedPayload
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

    /** @return PackageData|null */
    public function package(): ?array
    {
        return $this->toArray()['package'];
    }

    /** @return OrganizationData|null */
    public function organization(): ?array
    {
        return $this->toArray()['organization'];
    }

    /** @return UserData|null */
    public function sender(): ?array
    {
        return $this->toArray()['sender'];
    }
}
