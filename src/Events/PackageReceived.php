<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type PackagePayloadData from WireShapes
 *
 * @extends WebhookReceived<PackagePayloadData>
 */
final readonly class PackageReceived extends WebhookReceived {}
